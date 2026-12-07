<?php
require __DIR__.'/../_app/cloud.php';must_login('z5/login.php');$type=(string)($_REQUEST['type']??'file');$id=(int)($_REQUEST['id']??0);$err='';
if(!in_array($type,['file','folder'],true)||$id<=0){http_response_code(400);exit('Nieznany element.');}
$table=$type==='file'?'cloud_files':'cloud_folders';$item=run('SELECT * FROM '.$table.' WHERE id=? AND '.($type==='file'?'owner_id':'owner_id').'=?',[$id,uid()])->fetch();if(!$item){http_response_code(403);exit('Nie możesz udostępnić tego elementu.');}
if(is_post()){
 verify_csrf();$recipient=trim((string)($_POST['recipient']??''));$r=run('SELECT id FROM users WHERE username=?',[$recipient])->fetch();
 if(!$r)$err='Nie znaleziono użytkownika.';
 elseif((int)$r['id']===uid())$err='Nie musisz udostępniać pliku samemu sobie.';
 else{run('INSERT INTO cloud_shares (owner_id,recipient_id,file_id,folder_id) VALUES (?,?,?,?)',[uid(),$r['id'],$type==='file'?$id:null,$type==='folder'?$id:null]);flash('Udostępniono element użytkownikowi '.$recipient);jump('z5/udostepnianie.php');}
}
page_start('Udostępnij element','z5');echo '<div class="card centered-box"><div class="card-title">Udostępnij '.($type==='file'?'plik':'katalog').'</div><div class="card-body"><p><b>'.e($item['name']).'</b></p>';if($err)echo '<div class="alert err">'.e($err).'</div>';
echo '<form method="post">'.csrf_field().'<input type="hidden" name="type" value="'.e($type).'"><input type="hidden" name="id" value="'.$id.'"><label class="field">Nazwa użytkownika odbiorcy</label><div class="form-row"><input name="recipient" required placeholder="np. user2"></div><button class="btn btn-primary">Udostępnij</button> <a href="'.e(url('z5/index.php')).'" class="btn btn-secondary">Anuluj</a></form><p class="notice">Odbiorca ma tylko prawo odczytu i pobierania. Nie może modyfikować Twoich plików.</p></div></div>';page_end('z5');
