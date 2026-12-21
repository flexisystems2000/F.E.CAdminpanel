<?php
declare(strict_types=1);
require_once __DIR__.'/includes/oauth-server.php';
if($_SERVER['REQUEST_METHOD']!=='POST')fo_json(['error'=>'invalid_request'],405);
try{$b=fo_body();$token=(string)($b['token']??'');if($token==='')fo_json(['revoked'=>true]);$path='oauthTokens/'.hash('sha256',$token);$d=fo_fs_get($path);if(!empty($d['fields']))fo_fs_set($path,['revoked'=>true,'revoked_at'=>time()]);fo_json(['revoked'=>true]);}catch(Throwable $e){fo_json_error($e);}
