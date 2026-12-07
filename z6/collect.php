<?php
/** Uzupełnia dane wizyty uzyskane z JS; identyfikator należy do bieżącej sesji. */
require __DIR__.'/../_app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
if(!is_post()){http_response_code(405);echo '{"ok":false}';exit;}
$body=json_decode((string)file_get_contents('php://input'),true);
if(!is_array($body) || !hash_equals(csrf(), (string)($body['csrf']??'')) ||
   !in_array((int)($body['id']??0), (array)($_SESSION['pw_z3_last_ids']??[]), true)){
  // Ostatni identyfikator musi zostać utrwalony w sesji podczas wyświetlenia strony.
  http_response_code(403);echo '{"ok":false}';exit;
}
try{
  $id=(int)$body['id'];
  $screen=substr((string)($body['screen_size']??''),0,32);
  $window=substr((string)($body['window_size']??''),0,32);
  $colors=max(0,min(65535,(int)($body['colors']??0)));
  $cookies=substr((string)($body['cookies']??''),0,8);
  $java=substr((string)($body['java']??''),0,8);
  $lang=substr((string)($body['lang']??''),0,40);
  $st=run('UPDATE goscieportalu SET screen_size=?,window_size=?,colors=?,cookies=?,java=?,lang=? WHERE id=? AND ipaddress=?',
      [$screen,$window,$colors,$cookies,$java,$lang,$id,ip_addr()]);
  echo json_encode(['ok'=>$st->rowCount()>0]);
}catch(Throwable $e){http_response_code(500);echo '{"ok":false}';}
