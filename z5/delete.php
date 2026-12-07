<?php
require __DIR__.'/../_app/cloud.php';must_login('z5/login.php');if(!is_post()){http_response_code(405);exit;}verify_csrf();
$id=(int)($_POST['id']??0);$type=(string)($_POST['type']??'');
if($type==='file'){
 $f=run('SELECT * FROM cloud_files WHERE id=? AND owner_id=?',[$id,uid()])->fetch();
 if(!$f){http_response_code(403);exit('Nie można usunąć pliku.');}
 run('DELETE FROM cloud_files WHERE id=? AND owner_id=?',[$id,uid()]);@unlink(cloud_file_path($f));flash('Plik został usunięty.');jump('z5/index.php?dir='.(int)$f['folder_id']);
}
if($type==='folder'){
 $f=cloud_folder($id,uid());if(!$f||$id===0){http_response_code(403);exit('Nie można usunąć folderu.');}
 $count=(int)run('SELECT COUNT(*) FROM cloud_files WHERE folder_id=?',[$id])->fetchColumn()+(int)run('SELECT COUNT(*) FROM cloud_folders WHERE parent_id=?',[$id])->fetchColumn();
 if($count>0)flash('Najpierw usuń zawartość folderu.','err');else{run('DELETE FROM cloud_folders WHERE id=? AND owner_id=?',[$id,uid()]);flash('Folder został usunięty.');}
 jump('z5/index.php?dir='.(int)$f['parent_id']);
}
http_response_code(400);exit('Nieznana operacja.');
