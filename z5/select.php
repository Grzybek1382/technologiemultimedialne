<?php
require __DIR__.'/../_app/cloud.php';must_login('z5/login.php');
$dir=(int)($_REQUEST['dir']??0);$folder=cloud_folder($dir,uid());if(!$folder){http_response_code(404);exit('Folder nie istnieje.');}$err='';
if(is_post()){
 verify_csrf();$f=$_FILES['file']??null;
 if(!$f||$f['error']!==UPLOAD_ERR_OK)$err='Wybierz plik. Jeśli jest za duży, sprawdź limit hostingu i PHP.';
 elseif($f['size']>10*1024*1024)$err='Maksymalny rozmiar pliku to 10 MB.';
 else{
  $name=basename(str_replace('\\','/',(string)$f['name']));
  if($name===''||strlen($name)>255)$err='Nieprawidłowa nazwa pliku.';
  else{
   require_storage();$folderPath=dirname(__DIR__).'/storage/cloud/'.uid();if(!is_dir($folderPath))mkdir($folderPath,0750,true);
   $store=bin2hex(random_bytes(20)).'.bin';
   if(!move_uploaded_file($f['tmp_name'],$folderPath.'/'.$store))$err='Nie udało się zapisać pliku. Sprawdź uprawnienia storage/cloud.';
   else{
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($folderPath.'/'.$store);
    try{run('INSERT INTO cloud_files (owner_id,folder_id,name,stored_name,size,mime) VALUES (?,?,?,?,?,?)',[uid(),$dir?:null,$name,$store,(int)$f['size'],$mime]);flash('Wgrano plik: '.$name);jump('z5/index.php?dir='.$dir);}
    catch(Throwable $e){@unlink($folderPath.'/'.$store);$err='Nie udało się dodać pliku do bazy.';}
   }
  }
 }
}
page_start('Wgrywanie pliku (z5)','z5');echo '<div class="card centered-box"><div class="card-title">Wgrywanie pliku (z5)</div><div class="card-body">';if($err)echo '<div class="alert err">'.e($err).'</div>';
echo '<p>Katalog docelowy: <code>files/'.e(user()['username']).'</code></p><form method="post" enctype="multipart/form-data">'.csrf_field().'<input type="hidden" name="dir" value="'.$dir.'"><label class="field">Wybierz plik</label><div class="form-row"><input name="file" type="file" required></div><p class="notice">Maksymalny rozmiar pliku: <b>10,0 MB</b>. Limit hostingowy może być niższy. Filmy najlepiej przechowywać zewnętrznie.</p><button class="btn btn-primary">Wgraj</button> <a href="'.e(url('z5/index.php').'?dir='.$dir).'" class="btn btn-secondary">Anuluj</a></form></div></div>';page_end('z5');
