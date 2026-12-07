<?php
require __DIR__.'/../_app/cloud.php';must_login('z5/login.php');
$dir=(int)($_REQUEST['dir']??0);$folder=cloud_folder($dir,uid());if(!$folder){http_response_code(404);exit('Nie znaleziono folderu.');}$err='';
if(is_post()){
 verify_csrf();$name=trim((string)($_POST['name']??''));
 if((int)$folder['depth']>=4)$err='Osiągnięto limit 4 poziomów zagnieżdżenia.';
 elseif($name===''||strlen($name)>120||str_contains($name,'/')||str_contains($name,'\\')||in_array($name,['.','..'],true))$err='Podaj poprawną nazwę katalogu (bez / i \\).';
 else{run('INSERT INTO cloud_folders (owner_id,parent_id,name,depth) VALUES (?,?,?,?)',[uid(),$dir?:null,$name,(int)$folder['depth']+1]);flash('Utworzono folder: '.$name);jump('z5/index.php?dir='.$dir);}
}
page_start('Nowy katalog (z5)','z5');echo '<div class="card centered-box"><div class="card-title">Nowy katalog (z5)</div><div class="card-body">';if($err)echo '<div class="alert err">'.e($err).'</div>';
echo '<p>Katalog nadrzędny: <code>files/'.e(user()['username']).'</code> (poziom '.e($folder['depth']).' z 4)</p><form method="post">'.csrf_field().'<input type="hidden" name="dir" value="'.$dir.'"><label class="field">Nazwa nowego katalogu</label><div class="form-row"><input name="name" required></div><button class="btn btn-success">Utwórz katalog</button> <a class="btn btn-secondary" href="'.e(url('z5/index.php').'?dir='.$dir).'">Anuluj</a></form></div></div>';page_end('z5');
