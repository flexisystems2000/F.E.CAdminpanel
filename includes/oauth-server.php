<?php
declare(strict_types=1);

/**
 * Flexi OAuth 2.0 / PKCE server helpers.
 * Requires FIREBASE_SERVICE_ACCOUNT_JSON and FLEXI_OAUTH_ADMIN_EMAILS
 * (or FLEXI_OAUTH_ADMIN_UIDS) in the PHP host environment.
 */
const FLEXI_OAUTH_PROJECT = 'waec2026jamb2027';
const FLEXI_OAUTH_API_KEY = 'AIzaSyA0bM6pk1T1peGSS7quvFPEMOMuplnNRNM';
const FLEXI_OAUTH_SCOPES = ['profile:read', 'results:read', 'attempts:read'];

function fo_json(array $data, int $status=200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function fo_b64u(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function fo_random(int $bytes=32): string { return fo_b64u(random_bytes($bytes)); }
function fo_body(): array {
    $raw=file_get_contents('php://input') ?: '';
    $j=json_decode($raw,true);
    return is_array($j) ? $j : $_POST;
}
function fo_bearer(): string {
    $h=$_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!$h && function_exists('getallheaders')) { $a=getallheaders(); $h=$a['Authorization'] ?? $a['authorization'] ?? ''; }
    return preg_match('/^Bearer\s+(.+)$/i',trim($h),$m) ? trim($m[1]) : '';
}
function fo_http(string $method,string $url,array $headers=[],?string $body=null): array {
    $ctx=stream_context_create(['http'=>['method'=>$method,'header'=>implode("\r\n",$headers),'content'=>$body ?? '', 'timeout'=>20,'ignore_errors'=>true]]);
    $raw=@file_get_contents($url,false,$ctx);
    $line=$http_response_header[0] ?? '';
    preg_match('/\s(\d{3})\s/',$line,$m);
    $status=(int)($m[1] ?? 0);
    $data=is_string($raw) ? json_decode($raw,true) : null;
    if ($status<200 || $status>=300 || !is_array($data)) throw new RuntimeException('Secure upstream request failed (HTTP '.$status.').');
    return $data;
}
function fo_service_account(): array {
    $raw=getenv('FIREBASE_SERVICE_ACCOUNT_JSON') ?: '';
    $sa=json_decode($raw,true);
    if (!is_array($sa) || empty($sa['client_email']) || empty($sa['private_key'])) throw new RuntimeException('FIREBASE_SERVICE_ACCOUNT_JSON is not configured on the PHP host.');
    return $sa;
}
function fo_google_access_token(): string {
    static $cached=null;
    if ($cached) return $cached;
    $sa=fo_service_account();
    $now=time();
    $head=fo_b64u(json_encode(['alg'=>'RS256','typ'=>'JWT']));
    $claims=fo_b64u(json_encode(['iss'=>$sa['client_email'],'scope'=>'https://www.googleapis.com/auth/datastore','aud'=>'https://oauth2.googleapis.com/token','iat'=>$now,'exp'=>$now+3500]));
    $input=$head.'.'.$claims;
    if (!openssl_sign($input,$sig,$sa['private_key'],OPENSSL_ALGO_SHA256)) throw new RuntimeException('Could not sign Google service assertion.');
    $token=fo_http('POST','https://oauth2.googleapis.com/token',['Content-Type: application/x-www-form-urlencoded'],http_build_query(['grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer','assertion'=>$input.'.'.fo_b64u($sig)]));
    return $cached=(string)$token['access_token'];
}
function fo_firestore_url(string $path): string {
    return 'https://firestore.googleapis.com/v1/projects/'.FLEXI_OAUTH_PROJECT.'/databases/(default)/documents/'.ltrim($path,'/');
}
function fo_fs_value(mixed $v): array {
    if (is_string($v)) return ['stringValue'=>$v];
    if (is_int($v)) return ['integerValue'=>(string)$v];
    if (is_float($v)) return ['doubleValue'=>$v];
    if (is_bool($v)) return ['booleanValue'=>$v];
    if ($v===null) return ['nullValue'=>null];
    if (is_array($v)) {
        if (array_is_list($v)) return ['arrayValue'=>['values'=>array_map('fo_fs_value',$v)]];
        $fields=[]; foreach($v as $k=>$x)$fields[$k]=fo_fs_value($x);
        return ['mapValue'=>['fields'=>$fields]];
    }
    throw new InvalidArgumentException('Unsupported Firestore value.');
}
function fo_fs_decode(array $fields): array {
    $out=[];
    foreach($fields as $k=>$v) {
        foreach(['stringValue','integerValue','doubleValue','booleanValue','timestampValue'] as $t) if(array_key_exists($t,$v)){$out[$k]=$v[$t];continue 2;}
        if(isset($v['nullValue'])){$out[$k]=null;continue;}
        if(isset($v['mapValue']['fields'])){$out[$k]=fo_fs_decode($v['mapValue']['fields']);continue;}
        if(isset($v['arrayValue']['values'])){$out[$k]=array_map(function($x){return fo_fs_decode(['x'=>$x])['x'] ?? null;},$v['arrayValue']['values']);continue;}
        $out[$k]=null;
    }
    return $out;
}
function fo_fs(string $method,string $path,?array $payload=null,array $query=[]): array {
    $url=fo_firestore_url($path);
    if($query)$url.='?'.http_build_query($query);
    $headers=['Authorization: Bearer '.fo_google_access_token(),'Accept: application/json'];
    $body=null;
    if($payload!==null){$headers[]='Content-Type: application/json';$body=json_encode($payload,JSON_THROW_ON_ERROR);}
    $ctx=stream_context_create(['http'=>['method'=>$method,'header'=>implode("\r\n",$headers),'content'=>$body ?? '', 'timeout'=>20,'ignore_errors'=>true]]);
    $raw=@file_get_contents($url,false,$ctx);$line=$http_response_header[0] ?? '';preg_match('/\s(\d{3})\s/',$line,$m);$status=(int)($m[1] ?? 0);
    if($status===404) return [];
    if($status<200||$status>=300) throw new RuntimeException('Firestore request failed (HTTP '.$status.').');
    return is_string($raw)&&$raw!=='' ? (json_decode($raw,true) ?: []) : [];
}
function fo_fs_get(string $path): array { return fo_fs('GET',$path); }
function fo_fs_create(string $path,array $fields): array {
    $parts=explode('/',$path);$id=array_pop($parts);$parent=implode('/',$parts);
    return fo_fs('POST',$parent,['fields'=>array_map('fo_fs_value',$fields)],['documentId'=>$id]);
}
function fo_fs_set(string $path,array $fields): array {
    $encoded=[];foreach($fields as $k=>$v)$encoded[$k]=fo_fs_value($v);
    $mask=[];foreach(array_keys($fields) as $k)$mask[]='updateMask.fieldPaths='.$k;
    $url=fo_firestore_url($path).'?'.implode('&',array_map(fn($k)=>'updateMask.fieldPaths='.rawurlencode($k),array_keys($fields)));
    $headers=['Authorization: Bearer '.fo_google_access_token(),'Content-Type: application/json','Accept: application/json'];
    $ctx=stream_context_create(['http'=>['method'=>'PATCH','header'=>implode("\r\n",$headers),'content'=>json_encode(['fields'=>$encoded]),'timeout'=>20,'ignore_errors'=>true]]);
    $raw=@file_get_contents($url,false,$ctx);$line=$http_response_header[0] ?? '';preg_match('/\s(\d{3})\s/',$line,$m);$status=(int)($m[1]??0);
    if($status<200||$status>=300)throw new RuntimeException('Firestore update failed (HTTP '.$status.').');
    return json_decode((string)$raw,true) ?: [];
}
function fo_fs_delete(string $path): void { fo_fs('DELETE',$path); }
function fo_verify_firebase_user(string $idToken): array {
    if($idToken==='') throw new RuntimeException('Sign in to your Flexi account first.');
    $r=fo_http('POST','https://identitytoolkit.googleapis.com/v1/accounts:lookup?key='.FLEXI_OAUTH_API_KEY,['Content-Type: application/json'],json_encode(['idToken'=>$idToken]));
    $u=$r['users'][0] ?? null;
    if(!is_array($u)||empty($u['localId']))throw new RuntimeException('Your Flexi login session could not be verified.');
    return ['uid'=>(string)$u['localId'],'email'=>(string)($u['email']??''),'name'=>(string)($u['displayName']??''),'photoURL'=>(string)($u['photoUrl']??'')];
}
function fo_require_admin(array $user): void {
    $emails=array_filter(array_map('trim',explode(',',getenv('FLEXI_OAUTH_ADMIN_EMAILS') ?: '')));
    $uids=array_filter(array_map('trim',explode(',',getenv('FLEXI_OAUTH_ADMIN_UIDS') ?: '')));
    $allowed=($user['email']!=='' && in_array(strtolower($user['email']),array_map('strtolower',$emails),true)) || in_array($user['uid'],$uids,true);
    if(!$allowed) throw new RuntimeException('This Flexi account is not authorised to manage connector platforms.');
}
function fo_require_client(string $clientId): array {
    if(!preg_match('/^[A-Za-z0-9_-]{20,100}$/',$clientId))throw new RuntimeException('Invalid client_id.');
    $doc=fo_fs_get('oauthClients/'.$clientId);
    $f=fo_fs_decode($doc['fields']??[]);
    if(!$f || empty($f['active']))throw new RuntimeException('This platform is not registered or is disabled.');
    return $f;
}
function fo_json_error(Throwable $e,int $status=400): never { fo_json(['error'=>'invalid_request','error_description'=>$e->getMessage()],$status); }
