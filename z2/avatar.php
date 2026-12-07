<?php
require __DIR__.'/../_app/bootstrap.php';
$id=(int)($_GET['id']??0);
$r=run('SELECT avatar_path FROM users WHERE id=?',[$id])->fetch();
if(!$r||!$r['avatar_path']){http_response_code(404);exit;}
$path=dirname(__DIR__).'/storage/avatars/'.basename($r['avatar_path']);
if(!is_file($path)){http_response_code(404);exit;}
$f=new finfo(FILEINFO_MIME_TYPE);header('Content-Type: '.$f->file($path));header('X-Content-Type-Options: nosniff');readfile($path);
