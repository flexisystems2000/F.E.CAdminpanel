<?php
declare(strict_types=1);
require_once __DIR__.'/includes/oauth-server.php';
try{
 $id=(string)($_GET['client_id']??'');$c=fo_require_client($id);
 fo_json(['client_id'=>$id,'name'=>$c['name'],'logo_url'=>$c['logo_url']??'','scopes'=>$c['scopes']??[]]);
}catch(Throwable $e){fo_json_error($e,404);}
