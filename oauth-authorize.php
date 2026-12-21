<?php
declare(strict_types=1);
require_once __DIR__.'/includes/oauth-server.php';
if($_SERVER['REQUEST_METHOD']!=='POST')fo_json(['error'=>'invalid_request'],405);
try{
 $user=fo_verify_firebase_user(fo_bearer());$b=fo_body();
 $id=(string)($b['client_id']??'');$client=fo_require_client($id);
 $redirect=(string)($b['redirect_uri']??'');if(!in_array($redirect,$client['redirect_uris']??[],true))throw new RuntimeException('The redirect URI is not registered for this platform.');
 if(($b['response_type']??'')!=='code')throw new RuntimeException('Only response_type=code is supported.');
 if(($b['code_challenge_method']??'')!=='S256')throw new RuntimeException('PKCE S256 is required.');
 $challenge=(string)($b['code_challenge']??'');if(!preg_match('/^[A-Za-z0-9_-]{43}$/',$challenge))throw new RuntimeException('Invalid PKCE code challenge.');
 $requested=preg_split('/\s+/',trim((string)($b['scope']??''))) ?: [];
 $allowed=$client['scopes']??[];if(!$requested||array_diff($requested,$allowed))throw new RuntimeException('Requested scope is not allowed for this client.');
 $code=fo_random(32);fo_fs_create('oauthCodes/'.hash('sha256',$code),['client_id'=>$id,'uid'=>$user['uid'],'redirect_uri'=>$redirect,'code_challenge'=>$challenge,'scopes'=>$requested,'created_at'=>time(),'expires_at'=>time()+300,'consumed'=>false]);
 fo_json(['code'=>$code,'state'=>(string)($b['state']??'')]);
}catch(Throwable $e){fo_json_error($e);}
