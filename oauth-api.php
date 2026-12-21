<?php
declare(strict_types=1);
require_once __DIR__.'/includes/oauth-server.php';
try{
 $token=fo_bearer();if($token==='')fo_json(['error'=>'invalid_token'],401);
 $path='oauthTokens/'.hash('sha256',$token);$doc=fo_fs_get($path);$t=fo_fs_decode($doc['fields']??[]);
 if(!$t||!empty($t['revoked'])||(int)($t['expires_at']??0)<time())fo_json(['error'=>'invalid_token'],401);
 $route=(string)($_GET['resource']??'me');
 if($route==='me'){
  if(!in_array('profile:read',$t['scopes']??[],true))fo_json(['error'=>'insufficient_scope'],403);
  $profile=fo_fs_get('profiles/'.rawurlencode((string)$t['uid']));$p=fo_fs_decode($profile['fields']??[]);
  fo_json(['uid'=>$t['uid'],'display_name'=>$p['displayName']??$p['name']??null,'email'=>$p['email']??null,'photo_url'=>$p['photoURL']??null]);
 }
  if($route==='attempts'){
  if(!in_array('attempts:read',$t['scopes']??[],true))fo_json(['error'=>'insufficient_scope'],403);
  // Restrict every request to the UID authenticated into this access token.
  $query=['structuredQuery'=>['from'=>[['collectionId'=>'leaderboard']],'where'=>['fieldFilter'=>['field'=>['fieldPath'=>'uid'],'op'=>'EQUAL','value'=>['stringValue'=>(string)$t['uid']]]],'orderBy'=>[['field'=>['fieldPath'=>'timestamp'],'direction'=>'DESCENDING']],'limit'=>25]];
  $rows=fo_fs('POST',':runQuery',$query);$out=[];
  foreach($rows as $row){
   if(empty($row['document']))continue;
   $d=$row['document'];$f=fo_fs_decode($d['fields']??[]);
   $out[]=['attempt_id'=>$f['attemptId']??basename($d['name']),'exam'=>$f['exam']??null,'score'=>$f['rawScore']??null,'percentage'=>$f['percentage']??null,'total_questions'=>$f['totalQuestions']??null,'time_taken_seconds'=>$f['speedSec']??null,'subject_scores'=>$f['subjectScores']??[],'questions'=>$f['questions']??[],'answers'=>$f['answers']??[],'marking_authority'=>$f['markingAuthority']??null,'marking_status'=>$f['markingStatus']??null,'submitted_at'=>$f['timestamp']??null];
  }
  fo_json(['attempts'=>$out,'limit'=>25]);
 }
 if($route==='results'){
  if(!in_array('results:read',$t['scopes']??[],true))fo_json(['error'=>'insufficient_scope'],403);
  $query=['structuredQuery'=>['from'=>[['collectionId'=>'leaderboard']],'where'=>['fieldFilter'=>['field'=>['fieldPath'=>'uid'],'op'=>'EQUAL','value'=>['stringValue'=>(string)$t['uid']]]],'orderBy'=>[['field'=>['fieldPath'=>'timestamp'],'direction'=>'DESCENDING']],'limit'=>100]];
  $rows=fo_fs('POST',':runQuery',$query);$out=[];
  foreach($rows as $row){if(empty($row['document']))continue;$d=$row['document'];$f=fo_fs_decode($d['fields']??[]);$out[]=['exam'=>$f['exam']??null,'score'=>$f['score']??null,'percentage'=>$f['percentage']??null,'subject_scores'=>$f['subjectScores']??[],'taken_at'=>$f['timestamp']??null];}
  fo_json(['results'=>$out]);
 }
 fo_json(['error'=>'not_found'],404);
}catch(Throwable $e){fo_json_error($e,500);}
