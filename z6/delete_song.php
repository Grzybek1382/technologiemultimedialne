<?php
require __DIR__.'/../_app/music.php';must_login('z6/login.php');if(!is_post()){http_response_code(405);exit;}verify_csrf();
$s=run('SELECT * FROM songs WHERE id=?',[(int)($_POST['id']??0)])->fetch();if(!$s||(!admin()&&(int)$s['user_id']!==uid())){http_response_code(403);exit('Nie możesz usunąć tego utworu.');}
run('DELETE FROM songs WHERE id=?',[$s['id']]);@unlink(dirname(__DIR__).'/storage/music/'.(int)$s['user_id'].'/'.basename($s['stored_name']));flash('Usunięto utwór.');jump('z6/select.php');
