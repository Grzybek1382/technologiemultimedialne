<?php
require __DIR__.'/../_app/cloud.php';must_login('z5/login.php');
$shareId=(int)($_GET['share']??0);$dir=(int)($_GET['dir']??0);$readonly=$shareId>0;$owner=uid();$root=0;
if($readonly){
 $share=run('SELECT * FROM cloud_shares WHERE id=? AND recipient_id=? AND folder_id IS NOT NULL',[$shareId,uid()])->fetch();
 if(!$share){http_response_code(403);exit('Brak dostępu do udostępnionego folderu.');}
 $owner=(int)$share['owner_id'];$root=(int)$share['folder_id'];
 if($dir===0)$dir=$root;
 if(!folder_descendant($dir,$root)){http_response_code(403);exit('Brak dostępu do folderu.');}
}
$folder=cloud_folder($dir,$owner);if(!$folder){http_response_code(404);exit('Folder nie istnieje.');}
$base=$dir===0?'parent_id IS NULL':'parent_id=?';$args=$dir===0?[$owner]:[$owner,$dir];
$folders=run('SELECT * FROM cloud_folders WHERE owner_id=? AND '.$base.' ORDER BY name',$args)->fetchAll();
$files=run('SELECT * FROM cloud_files WHERE owner_id=? AND '.($dir===0?'folder_id IS NULL':'folder_id=?').' ORDER BY name',$args)->fetchAll();
$size=run('SELECT COALESCE(SUM(size),0) FROM cloud_files WHERE owner_id=?',[$owner])->fetchColumn();
page_start('MyCloud – mój dysk','z5',true);
echo '<h1>MyCloud - mój dysk (z5)</h1><p>Zalogowany jako: <b>'.e(user()['username']).'</b> &nbsp;|&nbsp; <a href="'.e(url('index.php')).'">← Powrót do listy zadań</a></p>';
$back=$readonly?'?share='.$shareId:'';
echo '<div class="crumbs"><a href="'.e(url('z5/index.php').$back).'">📁 Dysk</a>';
foreach(folder_breadcrumb($dir,$owner) as $bc)echo ' / <a href="'.e(url('z5/index.php').'?dir='.$bc['id'].($readonly?'&share='.$shareId:'')).'">'.e($bc['name']).'</a>';
echo '</div>';
if($dir>0){$parent=(int)$folder['parent_id'];if(!$readonly||$dir!==$root)echo '<p><a href="'.e(url('z5/index.php').'?dir='.$parent.($readonly?'&share='.$shareId:'')).'">↰ Katalog nadrzędny</a></p>';}
if(!$readonly)echo '<div class="cloud-toolbar"><a class="btn btn-success" href="'.e(url('z5/mkdir.php').'?dir='.$dir).'">＋ Nowy katalog</a><a class="btn btn-primary" href="'.e(url('z5/select.php').'?dir='.$dir).'">⇧ Wgraj plik</a><button type="button" id="toggleView">Widok: lista</button></div>';
else echo '<div class="alert">Folder udostępniony – możesz przeglądać i pobierać pliki, ale nie możesz ich modyfikować.</div>';
if(!$folders&&!$files)echo '<div class="alert">Ten katalog jest pusty. '.($readonly?'':'Wgraj plik lub utwórz podkatalog.').'</div>';
else{
 echo '<div class="cloud-items list-view" id="cloudItems">';
 foreach($folders as $f){$uri=url('z5/index.php').'?dir='.$f['id'].($readonly?'&share='.$shareId:'');echo '<div class="cloud-item"><span class="pic">📁</span><div class="item-info"><b><a href="'.e($uri).'">'.e($f['name']).'</a></b><div class="small muted">Katalog · Poziom '.e($f['depth']).'/4</div></div>';
  if(!$readonly){echo '<a href="'.e(url('z5/share.php').'?type=folder&id='.$f['id']).'" class="btn btn-sm">Udostępnij</a><form method="post" action="'.e(url('z5/delete.php')).'" class="inline" onsubmit="return confirm(\'Usunąć pusty katalog?\')">'.csrf_field().'<input type="hidden" name="type" value="folder"><input type="hidden" name="id" value="'.e($f['id']).'"><button class="btn btn-outline-danger btn-sm">Usuń</button></form>';}
  echo '</div>';
 }
 foreach($files as $f){
  $dl=url('z5/download.php').'?id='.(int)$f['id'];
  $preview=url('z5/preview.php').'?id='.(int)$f['id'];
  $kind=cloud_preview_type($f);
  $ext=strtoupper((string)pathinfo((string)$f['name'],PATHINFO_EXTENSION));
  $labels=['image'=>'Obraz','pdf'=>'PDF','text'=>'Tekst','audio'=>'MP3','video'=>'MP4'];
  $typeLabel=$labels[$kind]??($ext!==''?substr($ext,0,5):'PLIK');
  if($kind==='image'){
   $thumb='<img loading="lazy" class="cloud-thumb" src="'.e(url('z5/thumb.php').'?id='.(int)$f['id']).'" alt="Miniatura '.e($f['name']).'">';
  }elseif($kind==='video'){
   $thumb='<span class="cloud-video-thumb" data-video-src="'.e($preview).'" title="Miniatura filmu '.e($f['name']).'"><span class="cloud-file-glyph">▶<small>MP4</small></span></span>';
  }else{
   $thumb='<span class="cloud-file-glyph kind-'.e($kind?:'file').'" aria-hidden="true"><span class="cloud-doc-lines"></span><small>'.e($typeLabel).'</small></span>';
  }
  echo '<div class="cloud-item"><span class="pic">'.$thumb.'</span><div class="item-info"><b>'.e($f['name']).'</b><div class="small muted">'.e(number_format($f['size']/1024,1,',',' ')).' KB · '.e($f['created_at']).'</div></div>';
  if($kind){
   $eye='<svg width="17" height="17" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
   echo '<button type="button" class="btn btn-sm cloud-preview" title="Podgląd pliku" aria-label="Podgląd '.e($f['name']).'" data-kind="'.e($kind).'" data-preview="'.e($preview).'" data-name="'.e($f['name']).'">'.$eye.'<span>Podgląd</span></button>';
  }
  echo '<a href="'.e($dl).'" class="btn btn-sm btn-primary">⇩ Pobierz</a>';
  if(!$readonly){echo '<a href="'.e(url('z5/share.php').'?type=file&id='.$f['id']).'" class="btn btn-sm">Udostępnij</a><form method="post" action="'.e(url('z5/delete.php')).'" class="inline" onsubmit="return confirm(\'Usunąć plik?\')">'.csrf_field().'<input type="hidden" name="type" value="file"><input type="hidden" name="id" value="'.e($f['id']).'"><button class="btn btn-outline-danger btn-sm">Usuń</button></form>';}
  echo '</div>';
 }
 echo '</div>';
}
echo '<p class="notice" style="margin-top:20px">Katalog macierzysty: <code>files/'.e(user()['username']).'</code>. Można tworzyć podkatalogi do <b>4 poziomów</b> zagnieżdżenia. Pliki innych użytkowników są dostępne wyłącznie po udostępnieniu. Maksymalny rozmiar wgrywanego pliku to <b>10,0 MB</b>.</p>';
echo '<dialog id="cloudPreviewDialog" class="cloud-preview-dialog" aria-label="Podgląd pliku"><div class="cloud-dialog-top"><strong id="cloudPreviewTitle"></strong><button type="button" id="cloudPreviewClose" aria-label="Zamknij podgląd">✕ Zamknij</button></div><div id="cloudPreviewMedia" aria-live="polite"></div><div class="cloud-dialog-bottom"><span id="cloudPreviewHint"></span><a id="cloudPreviewDownload" class="btn btn-primary btn-sm" href="#">⇩ Pobierz plik</a></div></dialog>';
echo '<script src="'.e(url('z5/previews.js')).'?v=2" defer></script>';
echo '<script>const b=document.getElementById("toggleView"),c=document.getElementById("cloudItems");b?.addEventListener("click",()=>{c?.classList.toggle("grid-view");c?.classList.toggle("list-view");b.textContent=c?.classList.contains("grid-view")?"Widok: kafelki":"Widok: lista"})</script>';page_end('z5');
