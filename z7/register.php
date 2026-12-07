<?php
require __DIR__.'/../_app/netflix.php';
if(user())jump('z7/index.php');
$error='';
if(is_post()){
 verify_csrf();$login=trim((string)($_POST['username']??''));$pass=(string)($_POST['password']??'');$confirm=(string)($_POST['confirm']??'');
 if($login===''||$pass==='')$error='Podaj login i hasło.';
 elseif(strlen($login)>80)$error='Login może mieć najwyżej 80 bajtów.';
 elseif($pass!==$confirm)$error='Hasła muszą być takie same.';
 else{
  try{
   $avatar=null;$file=$_FILES['avatar']??null;
   if($file&&$file['error']!==UPLOAD_ERR_NO_FILE){
    if($file['error']!==UPLOAD_ERR_OK||(int)$file['size']>2*1024*1024)throw new RuntimeException('Avatar: maksymalnie 2 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);$ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
    if(!$ext)throw new RuntimeException('Avatar musi być JPG, PNG albo WEBP.');
    require_storage();$avatar=bin2hex(random_bytes(14)).'.'.$ext;
    if(!move_uploaded_file($file['tmp_name'],dirname(__DIR__).'/storage/avatars/'.$avatar))throw new RuntimeException('Nie udało się zapisać avatara.');
   }
   run('INSERT INTO users(username,`password`,avatar_path) VALUES (?,?,?)',[$login,$pass,$avatar]);
   nf_flash('Konto utworzone. Zaloguj się.');jump('z7/login.php');
  }catch(PDOException $e){$error=$e->getCode()==='23000'?'Taki login jest już zajęty.':'Błąd bazy danych.';}
  catch(Throwable $e){$error=$e->getMessage();}
 }
}
nf_head('Rejestracja','register');
echo '<main class="nf-container"><div class="nf-login-banner"><span class="over">MYNETFLIX · Z7</span><h1>Utwórz konto</h1><p>Do rejestracji nie jest potrzebny e-mail ani numer telefonu.</p></div><section class="nf-auth"><div class="nf-panel nf-auth-panel">';
if($error)echo '<p class="nf-notice err">'.e($error).'</p>';
echo '<form method="post" enctype="multipart/form-data">'.csrf_field().'<label class="nf-field">Login<input name="username" required autocomplete="username" value="'.e($_POST['username']??'').'"></label><label class="nf-field">Hasło<input type="password" name="password" autocomplete="new-password" required></label><label class="nf-field">Potwierdź hasło<input type="password" name="confirm" autocomplete="new-password" required></label><label class="nf-field">Avatar (opcjonalny)<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp"></label><button class="nf-btn red">Zarejestruj</button></form><p class="nf-auth-links">Masz konto? <a href="'.e(url('z7/login.php')).'">Zaloguj się</a></p></div></section></main>';
nf_foot();
