<?php
require __DIR__.'/../_app/music.php';must_login('z6/login.php');$err='';
if(is_post()){
 verify_csrf();$title=trim((string)($_POST['title']??''));$artist=trim((string)($_POST['artist']??''));$genre=(string)($_POST['genre']??'');$lyrics=trim((string)($_POST['lyrics']??''));$f=$_FILES['mp3']??null;
 if($title===''||$artist===''||!in_array($genre,genres(),true))$err='Uzupełnij tytuł, wykonawcę i gatunek.';
 elseif(strlen($title)>180||strlen($artist)>180)$err='Tytuł lub wykonawca jest za długi.';
 elseif(!$f||$f['error']!==UPLOAD_ERR_OK)$err='Wybierz plik MP3 (limit hostingu może być mniejszy niż 10 MB).';
 elseif($f['size']>10*1024*1024)$err='MP3 musi mieć nie więcej niż 10 MB.';
 elseif(strtolower(pathinfo($f['name'],PATHINFO_EXTENSION))!=='mp3')$err='Akceptowane są tylko pliki .mp3.';
 else{
  $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  if(!in_array($mime,['audio/mpeg','audio/mp3','application/octet-stream','audio/x-mpeg'],true))$err='Plik nie wygląda na plik MP3 (wykryto '.e($mime).').';
  else{
   require_storage();$folder=dirname(__DIR__).'/storage/music/'.uid();if(!is_dir($folder))mkdir($folder,0750,true);
   $filename=bin2hex(random_bytes(20)).'.mp3';
   if(!move_uploaded_file($f['tmp_name'],$folder.'/'.$filename))$err='Nie udało się zapisać MP3. Sprawdź uprawnienia do storage/music.';
   else{
    try{run('INSERT INTO songs (user_id,title,artist,genre,lyrics,stored_name,size,mime) VALUES (?,?,?,?,?,?,?,?)',[uid(),$title,$artist,$genre,$lyrics,$filename,(int)$f['size'],'audio/mpeg']);flash('Utwór został dodany do katalogu.');jump('z6/select.php');}
    catch(Throwable $e){@unlink($folder.'/'.$filename);$err='Błąd zapisu utworu do MySQL.';}
   }
  }
 }
}
page_start('Wgraj nowy utwór','z6');echo '<h1>Wgraj nowy utwór <span class="m-sub">Dodaj plik MP3 i opisz go, aby pojawił się w katalogu.</span></h1><div class="m-box" style="margin-top:25px">';if($err)echo '<div class="alert err">'.e($err).'</div>';
echo '<form method="post" enctype="multipart/form-data">'.csrf_field().'<div class="m-grid2"><div class="m-field"><label>TYTUŁ UTWORU</label><input name="title" required value="'.e($_POST['title']??'').'"></div><div class="m-field"><label>WYKONAWCA</label><input name="artist" required value="'.e($_POST['artist']??'').'"></div></div><div class="m-grid2"><div class="m-field"><label>GATUNEK MUZYCZNY</label><select name="genre" required><option value="">-- wybierz --</option>';foreach(genres() as $g)echo '<option value="'.e($g).'">'.e($g).'</option>';echo '</select></div><div class="m-field"><label>PLIK MP3 (MAX 10,0 MB)</label><input type="file" name="mp3" accept=".mp3,audio/mpeg" required></div></div><div class="m-field"><label>TEKST PIOSENKI (OPCJONALNIE)</label><textarea name="lyrics">'.e($_POST['lyrics']??'').'</textarea></div><button class="btn btn-primary">☁ Dodaj utwór</button> <a class="btn btn-secondary" href="'.e(url('z6/index.php')).'">Anuluj</a></form></div><p class="m-sub" style="margin-top:18px">Pliki trafiają do prywatnego katalogu <code>storage/music/'.e(user()['username']).'</code> (technicznie po ID konta), a odtwarzacz pobiera je przez kontrolowany strumień PHP.</p>';page_end('z6');
