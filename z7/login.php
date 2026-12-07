<?php
require __DIR__.'/../_app/netflix.php';
if(user())jump('z7/index.php');
$error='';
if(is_post()){
 verify_csrf();$login=trim((string)($_POST['username']??''));$pass=(string)($_POST['password']??'');
 if($login===''||$pass==='')$error='Wpisz dowolny niepusty login i hasło.';
 else{
  $u=run('SELECT id,`password` FROM users WHERE username=?',[$login])->fetch();
  if(($u && (string)$u['password'] === $pass)){
   session_regenerate_id(true);$_SESSION['uid']=(int)$u['id'];nf_log('pomyślne',$login);jump('z7/index.php');
  }
  nf_log('błędne',$login);$error='Nieprawidłowy login lub hasło.';
 }
}
nf_head('Logowanie','login');
echo '<main class="nf-container"><div class="nf-login-banner"><span class="over">MYNETFLIX · Z7</span><h1>Zaloguj się</h1><p>Oglądaj filmy i seriale w wybranym przez siebie czasie.</p></div><section class="nf-auth"><div class="nf-panel nf-auth-panel">';
if($error)echo '<p class="nf-notice err">'.e($error).'</p>';
echo '<form method="post">'.csrf_field().'<label class="nf-field">Login<input name="username" autocomplete="username" required value="'.e($_POST['username']??'').'"></label><label class="nf-field">Hasło<input name="password" type="password" autocomplete="current-password" required></label><button class="nf-btn red" type="submit">⇥ &nbsp; Zaloguj</button></form><p class="nf-auth-links">Nie masz konta? <a href="'.e(url('z7/register.php')).'">Zarejestruj się</a></p><div class="nf-note nf-auth-demo">Konta testowe: <b>admin/admin, user1/pass1, user2/pass2</b></div></div></section></main>';
nf_foot();
