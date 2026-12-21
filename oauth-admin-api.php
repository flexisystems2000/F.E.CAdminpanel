<?php
declare(strict_types=1);
require_once __DIR__.'/includes/oauth-server.php';
try {
 $user=fo_verify_firebase_user(fo_bearer()); fo_require_admin($user);
 if($_SERVER['REQUEST_METHOD']==='GET'){
  $docs=fo_fs('GET','oauthClients',null,['pageSize'=>100]);
  $items=[];
  foreach(($docs['documents']??[]) as $d){$id=basename($d['name']);$f=fo_fs_decode($d['fields']??[]);$items[]=['client_id'=>$id,'name'=>$f['name']??'','logo_url'=>$f['logo_url']??'','redirect_uris'=>$f['redirect_uris']??[],'scopes'=>$f['scopes']??[],'active'=>(bool)($f['active']??false),'client_type'=>$f['client_type']??'public','created_at'=>$f['created_at']??''];}
  fo_json(['clients'=>$items]);
 }
 if($_SERVER['REQUEST_METHOD']!=='POST')fo_json(['error'=>'method_not_allowed'],405);
 $b=fo_body();$action=(string)($b['action']??'');
 if($action==='register'){
  $name=trim((string)($b['name']??''));$logo=trim((string)($b['logo_url']??''));$uris=$b['redirect_uris']??[];$scopes=$b['scopes']??['profile:read','results:read'];$type=($b['client_type']??'public')==='confidential'?'confidential':'public';
  if($name===''||strlen($name)>100)throw new RuntimeException('Enter a platform name (maximum 100 characters).');
  if($logo!==''&&(!filter_var($logo,FILTER_VALIDATE_URL)||strtolower((string)parse_url($logo,PHP_URL_SCHEME))!=='https'))throw new RuntimeException('Logo URL must be a valid HTTPS URL.');
  if(!is_array($uris)||count($uris)<1||count($uris)>10)throw new RuntimeException('Add between 1 and 10 redirect URIs.');
  $clean=[];foreach($uris as $uri){$uri=trim((string)$uri);$p=parse_url($uri);if(!$p||empty($p['scheme'])||empty($p['host'])||strtolower($p['scheme'])!=='https'||isset($p['user'])||isset($p['pass'])||isset($p['fragment']))throw new RuntimeException('Every redirect URI must be an exact HTTPS URL without credentials or fragments.');$clean[]=$uri;}
  $clean=array_values(array_unique($clean));
  if(!is_array($scopes)||!$scopes||array_diff($scopes,FLEXI_OAUTH_SCOPES))throw new RuntimeException('One or more requested scopes are not supported.');
  $clientId=fo_random(24);$secret=$type==='confidential'?fo_random(40):'';
  fo_fs_create('oauthClients/'.$clientId,['name'=>$name,'logo_url'=>$logo,'redirect_uris'=>$clean,'scopes'=>array_values($scopes),'active'=>true,'client_type'=>$type,'client_secret_hash'=>$secret!==''?hash('sha256',$secret):'','created_at'=>gmdate('c'),'created_by'=>$user['uid']]);
  fo_json(['client_id'=>$clientId,'client_secret'=>$secret,'warning'=>'Copy the client secret now. It will not be shown again.']);
 }
 if($action==='set_scopes'){
  $id=(string)($b['client_id']??'');$scopes=$b['scopes']??[];
  if(!preg_match('/^[A-Za-z0-9_-]{20,100}$/',$id)||!is_array($scopes)||!$scopes||array_diff($scopes,FLEXI_OAUTH_SCOPES))throw new RuntimeException('Invalid client or unsupported scopes.');
  $existing=fo_fs_get('oauthClients/'.$id);if(empty($existing['fields']))throw new RuntimeException('Platform not found.');
  fo_fs_set('oauthClients/'.$id,['scopes'=>array_values(array_unique($scopes)),'updated_at'=>gmdate('c'),'updated_by'=>$user['uid']]);
  fo_json(['success'=>true]);
 }
 if($action==='set_active'){
  $id=(string)($b['client_id']??'');$active=(bool)($b['active']??false);
  if(!preg_match('/^[A-Za-z0-9_-]{20,100}$/',$id))throw new RuntimeException('Invalid client_id.');
  $existing=fo_fs_get('oauthClients/'.$id);if(empty($existing['fields']))throw new RuntimeException('Platform not found.');
  fo_fs_set('oauthClients/'.$id,['active'=>$active,'updated_at'=>gmdate('c'),'updated_by'=>$user['uid']]);
  fo_json(['success'=>true]);
 }
 fo_json(['error'=>'unsupported_action'],400);
} catch(Throwable $e){fo_json_error($e, str_contains($e->getMessage(),'not authorised')?403:400);}
