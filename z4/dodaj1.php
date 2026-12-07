<?php
require __DIR__.'/../_app/bootstrap.php';must_login('z4/login.php');$err='';
if(is_post()){
 verify_csrf();$host=strtolower(trim((string)($_POST['host']??'')));$port=(string)($_POST['port']??'80');
 if(!valid_host($host)||!port_valid($port))$err='Podaj poprawny host/IP i port w zakresie 1–65535.';
 else try{run('INSERT INTO monitors (user_id,host,port) VALUES (?,?,?)',[uid(),$host,(int)$port]);flash('Dodano host: '.$host.':'.$port);jump('z4/dodaj1.php');}
 catch(PDOException $e){$err='Ten host i port są już monitorowane na Twoim koncie.';}
}
$rows=run('SELECT m.*,u.username FROM monitors m JOIN users u ON u.id=m.user_id '.(admin()?'':' WHERE m.user_id=?').' ORDER BY m.id',admin()?[]:[uid()])->fetchAll();
page_start('Dodaj host / port','z4');echo '<h1>Dodaj host / port do monitorowania</h1><p class="back"><a href="'.e(url('z4/index.php')).'">← Panel z4</a> | <a href="'.e(url('z4/monitor.php')).'">Lista monitorowanych usług</a></p>';
if($err)echo '<div class="alert err">'.e($err).'</div>';
echo '<form method="post" class="fancy-form">'.csrf_field().'<div class="form-grid"><div><label class="field">Host (nazwa domenowa lub adres IP)</label><input type="text" name="host" placeholder="np. fb.com lub 192.0.2.1" required></div><div><label class="field">Port (usługa)</label><input type="number" name="port" min="1" max="65535" value="80" required></div><button type="submit" class="btn btn-primary">Dodaj do monitorowania</button></div><p class="notice">Dodawany jest zarówno adres hosta, jak i numer portu – na tym samym IP może działać kilka usług.</p></form>';
echo '<h3>Obecnie monitorowane usługi ('.(admin()?'wszyscy użytkownicy':'moje').'):</h3>';table_begin(['ID','Host','Port','Właściciel']);foreach($rows as $r)echo '<tr><td>'.e($r['id']).'</td><td>'.e($r['host']).'</td><td>'.e($r['port']).'</td><td>'.e($r['username']).'</td></tr>';table_end();page_end('z4');
