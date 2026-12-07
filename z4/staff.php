<?php
require __DIR__.'/../_app/bootstrap.php';must_admin();$err='';
if(is_post()){
 verify_csrf();$op=$_POST['op']??'assign';
 if($op==='worker'){
  $userId=(int)($_POST['user_id']??0);if($userId===uid())$err='Administrator nie może wyłączyć siebie.';
  else{run('UPDATE users SET worker=? WHERE id=? AND role="user"',[(int)($_POST['worker']??0),$userId]);flash('Zaktualizowano pracownika.');jump('z4/staff.php');}
 }else{
  $host=strtolower(trim((string)($_POST['host']??'')));$port=(string)($_POST['port']??'80');$worker=(int)($_POST['worker_id']??0);
  if(!valid_host($host)||!port_valid($port))$err='Podaj poprawny host i port.';
  elseif(!run('SELECT id FROM users WHERE id=? AND worker=1',[$worker])->fetch())$err='Wybierz pracownika z listy.';
  else{
   try{run('INSERT INTO monitors (user_id,host,port,responsible_id) VALUES (?,?,?,?)',[uid(),$host,(int)$port,$worker]);flash('Dodano host i przypisano pracownika.');jump('z4/staff.php');}
   catch(PDOException $e){$err='Ten host i port są już przypisane do konta administratora.';}
  }
 }
}
$workers=run('SELECT id,username FROM users WHERE worker=1 ORDER BY username')->fetchAll();
$rows=run('SELECT m.*,u.username,COALESCE(w.username,"-") AS worker_name FROM monitors m JOIN users u ON u.id=m.user_id LEFT JOIN users w ON w.id=m.responsible_id ORDER BY m.id')->fetchAll();
page_start('Pracownicy','z4');echo '<h1>Pracownicy – przypisywanie hostów do odpowiedzialnych osób</h1><p class="back"><a href="'.e(url('z4/index.php')).'">← Panel z4</a> | <a href="'.e(url('z4/monitor.php')).'">Lista monitorowanych usług</a></p>';
if($err)echo '<div class="alert err">'.e($err).'</div>';
echo '<form method="post" class="fancy-form">'.csrf_field().'<div class="form-grid"><div><label class="field">Host</label><input name="host" placeholder="np. fb.com" required></div><div><label class="field">Port</label><input name="port" value="80" type="number" required></div><div><label class="field">Pracownik odpowiedzialny</label><select name="worker_id" required><option value="">-- wybierz pracownika --</option>';
foreach($workers as $w)echo '<option value="'.e($w['id']).'">'.e($w['username']).'</option>';
echo '</select></div></div><p><button class="btn btn-primary">Dodaj i przypisz</button></p><p class="notice">Na liście pojawiają się wyłącznie użytkownicy z tabeli <code>users</code> z kolumną <code>worker = 1</code>.</p></form>';
echo '<h3>Przypisania hostów do pracowników:</h3>';table_begin(['ID','Host','Port','Właściciel','Pracownik']);foreach($rows as $r)echo '<tr><td>'.e($r['id']).'</td><td>'.e($r['host']).'</td><td>'.e($r['port']).'</td><td>'.e($r['username']).'</td><td>'.e($r['worker_name']).'</td></tr>';table_end();
echo '<h3>Ustawienia pracowników</h3>';table_begin(['Użytkownik','Pracownik','Akcja']);foreach(run('SELECT id,username,worker FROM users WHERE role="user"')->fetchAll() as $u)echo '<tr><td>'.e($u['username']).'</td><td>'.($u['worker']?'Tak':'Nie').'</td><td><form method="post">'.csrf_field().'<input type="hidden" name="op" value="worker"><input type="hidden" name="user_id" value="'.e($u['id']).'"><input type="hidden" name="worker" value="'.($u['worker']?'0':'1').'"><button class="btn btn-sm">'.($u['worker']?'Usuń uprawnienie pracownika':'Ustaw pracownikiem').'</button></form></td></tr>';table_end();page_end('z4');
