<?php
require __DIR__.'/../_app/cloud.php';must_login('z5/login.php');
if(is_post()){verify_csrf();$id=(int)($_POST['id']??0);run('DELETE FROM cloud_shares WHERE id=? AND owner_id=?',[$id,uid()]);flash('Cofnięto udostępnienie.');jump('z5/udostepnianie.php');}
$incoming=run('SELECT s.*,u.username AS owner_name,f.name AS file_name,d.name AS folder_name FROM cloud_shares s JOIN users u ON s.owner_id=u.id LEFT JOIN cloud_files f ON f.id=s.file_id LEFT JOIN cloud_folders d ON d.id=s.folder_id WHERE s.recipient_id=? ORDER BY s.created_at DESC',[uid()])->fetchAll();
$outgoing=run('SELECT s.*,u.username AS recipient_name,f.name AS file_name,d.name AS folder_name FROM cloud_shares s JOIN users u ON s.recipient_id=u.id LEFT JOIN cloud_files f ON f.id=s.file_id LEFT JOIN cloud_folders d ON d.id=s.folder_id WHERE s.owner_id=? ORDER BY s.created_at DESC',[uid()])->fetchAll();
page_start('Udostępnianie plików (z5)','z5',true);echo '<h1>Udostępnianie plików i katalogów (z5)</h1><p>Zalogowany jako: <b>'.e(user()['username']).'</b> &nbsp;|&nbsp; <a href="'.e(url('z5/index.php')).'">← Mój dysk</a></p><h2>Udostępnione mi</h2>';table_begin(['Właściciel','Element','Typ','Udostępniono','Akcje']);
foreach($incoming as $r){
 $file=(int)$r['file_id']>0;
 $link=$file?url('z5/download.php').'?id='.$r['file_id']:url('z5/index.php').'?share='.$r['id'];
 echo '<tr><td>'.e($r['owner_name']).'</td><td>'.e($file?$r['file_name']:$r['folder_name']).'</td><td><span class="tag">'.($file?'plik':'katalog').'</span></td><td>'.e($r['created_at']).'</td><td><a class="btn btn-primary btn-sm" href="'.e($link).'">'.($file?'⇩ Pobierz':'Przeglądaj').'</a> ';
 if($file){
  $kind=cloud_preview_type(['name'=>$r['file_name']]);
  if($kind){
   $preview=url('z5/preview.php').'?id='.(int)$r['file_id'];
   $eye='<svg width="17" height="17" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
   echo '<button type="button" class="btn btn-sm cloud-preview" title="Podgląd pliku" aria-label="Podgląd '.e($r['file_name']).'" data-preview="'.e($preview).'" data-name="'.e($r['file_name']).'" data-kind="'.e($kind).'">'.$eye.'<span>Podgląd</span></button>';
  }
 }
 echo '</td></tr>';
}
table_end();echo '<h2 style="margin-top:35px">Udostępnione przeze mnie</h2>';table_begin(['Odbiorca','Element','Typ','Udostępniono','Akcje']);
foreach($outgoing as $r){$file=(int)$r['file_id']>0;echo '<tr><td>'.e($r['recipient_name']).'</td><td>'.e($file?$r['file_name']:$r['folder_name']).'</td><td><span class="tag">'.($file?'plik':'katalog').'</span></td><td>'.e($r['created_at']).'</td><td><form method="post">'.csrf_field().'<input type="hidden" name="id" value="'.e($r['id']).'"><button class="btn btn-outline-danger btn-sm">Cofnij udostępnienie</button></form></td></tr>';}
table_end();echo '<p class="notice" style="margin-top:28px">Udostępnić można plik lub katalog z własnego dysku. Odbiorca może pobrać lub przeglądać jego zawartość, bez uprawnień do usuwania i modyfikacji.</p>';
echo '<dialog id="cloudPreviewDialog" class="cloud-preview-dialog" aria-label="Podgląd pliku"><div class="cloud-dialog-top"><strong id="cloudPreviewTitle"></strong><button type="button" id="cloudPreviewClose">✕ Zamknij</button></div><div id="cloudPreviewMedia" aria-live="polite"></div><div class="cloud-dialog-bottom"><span id="cloudPreviewHint"></span><a id="cloudPreviewDownload" class="btn btn-primary btn-sm" href="#">⇩ Pobierz plik</a></div></dialog>';
echo '<script src="'.e(url('z5/previews.js')).'?v=2" defer></script>';
page_end('z5');
