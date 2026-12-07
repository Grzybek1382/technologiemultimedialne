<?php
require __DIR__.'/../_app/bootstrap.php';must_login('z4/login.php');
$rows=run('SELECT m.*,u.username,COALESCE(w.username,"-") AS worker_name FROM monitors m JOIN users u ON u.id=m.user_id LEFT JOIN users w ON w.id=m.responsible_id'.(admin()?'':' WHERE m.user_id=?').' ORDER BY m.id',admin()?[]:[uid()])->fetchAll();
page_start('Lista monitorowanych usług','z4',true);
echo '<h1>Lista monitorowanych usług</h1><p><a href="'.e(url('z4/index.php')).'">← Panel z4</a> | <a href="'.e(url('z4/dodaj1.php')).'">Dodaj host / port</a> | <a href="'.e(url('z4/kasuj1.php')).'">Usuń host / port</a></p><div class="alert">Statusy są sprawdzane po stronie serwera. Odświeżanie co <b>10 sekund</b>; po awarii może być odtworzony sygnał dźwiękowy (po pierwszej interakcji z przeglądarką).</div>';
echo '<div id="monitorInfo" class="muted small">Pierwsze sprawdzanie…</div>';table_begin(['ID','Stan','Host / IP','Port','Właściciel','Pracownik','Sprawdzono','Nieudane próby']);
foreach($rows as $r){$id=(int)$r['id'];echo '<tr data-mon-id="'.$id.'"><td>'.$id.'</td><td class="mon-status"><span class="status-unknown">◯ Nieznany</span></td><td>'.e($r['host']).'</td><td>'.e($r['port']).'</td><td>'.e($r['username']).'</td><td>'.e($r['worker_name']).'</td><td class="mon-time">'.e($r['last_check']??'-').'</td><td class="mon-fails">'.e($r['fail_count']).'</td></tr>';}
table_end();echo '<script>window.MON_URL='.json_encode(url('z4/check.php')).';</script>';page_end('z4');
