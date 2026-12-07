<?php
require __DIR__.'/../_app/bootstrap.php';must_login('z4/login.php');$err='';
if(is_post()){
 verify_csrf();$id=(int)($_POST['id']??0);
 if($id>0){$s=run('DELETE FROM monitors WHERE id=?'.(admin()?'':' AND user_id=?'),admin()?[$id]:[$id,uid()]);if($s->rowCount())flash('Usunięto usługę z monitorowania.');else $err='Brak uprawnień lub usługa nie istnieje.';}
 else{
  $host=strtolower(trim((string)($_POST['host']??'')));$port=(string)($_POST['port']??'');
  if(!valid_host($host)||!port_valid($port))$err='Podaj poprawny host i port.';
  else {$s=run('DELETE FROM monitors WHERE host=? AND port=?'.(admin()?'':' AND user_id=?'),admin()?[$host,(int)$port]:[$host,(int)$port,uid()]);if($s->rowCount())flash('Usunięto: '.$host.':'.$port);else $err='Nie znaleziono usługi do usunięcia.';}
 }
 if(!$err)jump('z4/kasuj1.php');
}
$rows=run('SELECT m.*,u.username FROM monitors m JOIN users u ON u.id=m.user_id'.(admin()?'':' WHERE m.user_id=?').' ORDER BY m.id',admin()?[]:[uid()])->fetchAll();
page_start('Usuń host','z4');echo '<h1>Usuń host / port z monitorowania</h1><p class="back"><a href="'.e(url('z4/index.php')).'">← Panel z4</a> | <a href="'.e(url('z4/monitor.php')).'">Lista monitorowanych usług</a></p>';
if($err)echo '<div class="alert err">'.e($err).'</div>';
echo '<form method="post" class="fancy-form">'.csrf_field().'<div class="form-grid"><div><label class="field">Host (nazwa domenowa lub adres IP)</label><input type="text" name="host"></div><div><label class="field">Port (usługa)</label><input type="number" name="port" value="80"></div><button type="submit" class="btn btn-danger">Usuń z monitorowania</button></div><p class="notice">Podanie hosta i portu jest istotne – na jednym adresie IP może działać kilka monitorowanych usług.</p></form>';
echo '<h3>Obecnie monitorowane usługi:</h3>';table_begin(['ID','Host','Port','Właściciel','Akcja']);foreach($rows as $r){echo '<tr><td>'.e($r['id']).'</td><td>'.e($r['host']).'</td><td>'.e($r['port']).'</td><td>'.e($r['username']).'</td><td><form method="post" onsubmit="return confirm(\'Usunąć usługę?\')">'.csrf_field().'<input type="hidden" name="id" value="'.e($r['id']).'"><button class="btn btn-outline-danger btn-sm">Usuń</button></form></td></tr>';}table_end();page_end('z4');
