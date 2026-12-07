<?php
require __DIR__.'/../_app/music.php';must_login('z6/login.php');
$rows=run('SELECT * FROM visits '.(admin()?'':'WHERE user_id=?').' ORDER BY id DESC LIMIT 200',admin()?[]:[uid()])->fetchAll();
page_start('Rejestr logowań','z6');echo '<h1>Rejestr logowań</h1><p>← <a href="'.e(url('z6/index.php')).'">MySpotify</a> | Widok '.(admin()?'administratora: <b>wszystkie konta</b>':'użytkownika: <b>moje logowania</b>').'.</p><div class="table-scroll"><table class="m-logs"><thead><tr><th>ID</th><th>Data i godzina</th><th>Login</th><th>Wynik</th><th>Adres IP</th><th>Przeglądarka</th><th>Język</th></tr></thead><tbody>';
foreach($rows as $r){$kind=$r['event'];$color=$kind==='pomyślne'?'#16a34a':($kind==='błędne'?'#dc3545':'#6b7280');echo '<tr><td>'.e($r['id']).'</td><td>'.e($r['created_at']).'</td><td>'.e($r['login_name']??'-').'</td><td><span style="background:'.$color.';border-radius:4px;font-size:10px;padding:2px 5px">'.e($kind).'</span></td><td>'.e($r['ip']).'</td><td>'.e($r['browser']).'</td><td>'.e($r['lang']).'</td></tr>';}
echo '</tbody></table></div>';page_end('z6');
