<?php
declare(strict_types=1);
require_once __DIR__.'/includes/oauth-server.php';
header('Cache-Control: no-store');header('Pragma: no-cache');
if($_SERVER['REQUEST_METHOD']!=='POST')fo_json(['error'=>'invalid_request'],405);
try{
 $b=fo_body();$grant=(string)($b['grant_type']??'');
 if($grant!=='authorization_code')fo_json(['error'=>'unsupported_grant_type'],400);
 $id=(string)($b['client_id']??'');$client=fo_require_client($id);
 $redirect=(string)($b['redirect_uri']??'');if(!in_array($redirect,$client['redirect_uris']??[],true))throw new RuntimeException('redirect_uri mismatch.');
 if(($client['client_type']??'public')==='confidential'){
  $secret=(string)($b['client_secret']??'');if($secret===''||!hash_equals((string)$client['client_secret_hash'],hash('sha256',$secret)))fo_json(['error'=>'invalid_client'],401);
 }
 $code=(string)($b['code']??'');$verifier=(string)($b['code_verifier']??'');
 if(!preg_match('/^[A-Za-z0-9._~-]{43,128}$/',$verifier))throw new RuntimeException('Invalid PKCE code_verifier.');
 $docPath='oauthCodes/'.hash('sha256',$code);$doc=fo_fs_get($docPath);$f=fo_fs_decode($doc['fields']??[]);
 if(!$f||!empty($f['consumed'])||($f['client_id']??'')!==$id||($f['redirect_uri']??'')!==$redirect||(int)($f['expires_at']??0)<time())throw new RuntimeException('Authorization code is invalid, expired, or already used.');
 $challenge=fo_b64u(hash('sha256',$verifier,true));if(!hash_equals((string)$f['code_challenge'],$challenge))throw new RuntimeException('PKCE verification failed.');
 // Firestore updateTime precondition makes a code single-use under concurrent exchanges.
 $fields=['consumed'=>true,'consumed_at'=>time()];
 $encoded=[];foreach($fields as $k=>$v)$encoded[$k]=fo_fs_value($v);
 $url=fo_firestore_url($docPath).'?updateMask.fieldPaths=consumed&updateMask.fieldPaths=consumed_at&currentDocument.updateTime='.rawurlencode((string)($doc['updateTime']??''));
 $headers=['Authorization: Bearer '.fo_google_access_token(),'Content-Type: application/json'];
 $ctx=stream_context_create(['http'=>['method'=>'PATCH','header'=>implode("\r\n",$headers),'content'=>json_encode(['fields'=>$encoded]),'timeout'=>20,'ignore_errors'=>true]]);
 $raw=@file_get_contents($url,false,$ctx);$line=$http_response_header[0]??'';if(!preg_match('/\s2\d\d\s/',$line))throw new RuntimeException('Authorization code has already been exchanged.');
 $access=fo_random(32);$expires=3600;
 fo_fs_create('oauthTokens/'.hash('sha256',$access),['client_id'=>$id,'uid'=>$f['uid'],'scopes'=>$f['scopes'],'created_at'=>time(),'expires_at'=>time()+$expires,'revoked'=>false]);
 fo_json(['access_token'=>$access,'token_type'=>'Bearer','expires_in'=>$expires,'scope'=>implode(' ',$f['scopes'])]);
}catch(Throwable $e){fo_json(['error'=>'invalid_grant','error_description'=>$e->getMessage()],400);}
