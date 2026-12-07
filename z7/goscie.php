<?php
require __DIR__.'/../_app/netflix.php';nf_guard();
if(admin())$rows=run('SELECT * FROM movie_visits ORDER BY id DESC LIMIT 250')->fetchAll();
else $rows=run('SELECT * FROM movie_visits WHERE user_id=? ORDER BY id DESC LIMIT 250',[uid()])->fetchAll();
nf_head('Rejestr logowań i wizyt','goscie');
echo '<main class="nf-container">';nf_heading('Rejestr logowań i wizyt',admin()?'Widok administratora: wszystkie konta.':'Widok użytkownika: tylko własne zdarzenia.');
echo '<div class="nf-panel nf-table-scroll"><table class="nf-table"><thead><tr><th>ID</th><th>Data i godzina</th><th>Login</th><th>Wynik</th><th>Adres IP</th><th>Przeglądarka</th><th>Język</th></tr></thead><tbody>';
foreach($rows as $r){$event=(string)$r['event'];$class=$event==='pomyślne'?'ok':($event==='błędne'?'err':'');echo '<tr><td>'.(int)$r['id'].'</td><td>'.e($r['created_at']).'</td><td>'.e($r['login_name']??'-').'</td><td><span class="nf-badge '.e($class).'">'.e($event).'</span></td><td>'.e($r['ip']).'</td><td>'.e($r['browser']).'</td><td>'.e($r['lang']).'</td></tr>';}
if(!$rows)echo '<tr><td colspan="7">Brak zdarzeń.</td></tr>';
echo '</tbody></table></div></main>';nf_foot();
