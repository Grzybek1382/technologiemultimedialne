<?php
require __DIR__.'/../_app/cloud.php';must_login('z5/login.php');
$id=(int)($_GET['id']??0);$f=run('SELECT * FROM cloud_files WHERE id=?',[$id])->fetch();
if(!$f||!cloud_can_read($f)){http_response_code(403);exit('Plik niedostępny.');}
$path=cloud_file_path($f);if(!is_file($path)){http_response_code(404);exit('Plik nie istnieje na dysku.');}
header('Content-Type: application/octet-stream');header('X-Content-Type-Options: nosniff');
header('Content-Length: '.filesize($path));header('Content-Disposition: attachment; filename="download"; filename*=UTF-8\'\''.rawurlencode($f['name']));readfile($path);
