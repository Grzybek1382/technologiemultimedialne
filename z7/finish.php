<?php
require __DIR__.'/../_app/netflix.php';
header('Content-Type: application/json; charset=utf-8');
function nf_finish_reply(int $status,bool $ok,string $msg='',string $url=''):never {http_response_code($status);echo json_encode(['ok'=>$ok,'error'=>$msg,'url'=>$url],JSON_UNESCAPED_UNICODE);exit;}
if(!user())nf_finish_reply(401,false,'Zaloguj się ponownie.');
if(!is_post())nf_finish_reply(405,false,'Wymagana metoda POST.');
if(!hash_equals(csrf(),(string)($_POST['csrf']??'')))nf_finish_reply(419,false,'Błąd formularza CSRF.');
$up=(string)($_POST['upload_id']??'');$parts=filter_var($_POST['parts']??null,FILTER_VALIDATE_INT);
$title=trim((string)($_POST['title']??''));$director=trim((string)($_POST['director']??''));$genre=(string)($_POST['genre']??'');$description=trim((string)($_POST['description']??''));
if(!preg_match('/^[a-f0-9]{32}$/D',$up)||$parts===false||$parts<1||$parts>170)nf_finish_reply(422,false,'Niepoprawny identyfikator transferu.');
if($title===''||$director===''||strlen($title)>180||strlen($director)>180||!in_array($genre,nf_genres(),true))nf_finish_reply(422,false,'Wypełnij tytuł, reżysera i gatunek.');
if(strlen($description)>65000)nf_finish_reply(422,false,'Opis filmu jest zbyt długi.');
$partsDir=dirname(__DIR__).'/storage/video_chunks/'.uid().'/'.$up;
if(!is_dir($partsDir))nf_finish_reply(422,false,'Nie znaleziono części filmu.');
$base=dirname(__DIR__).'/storage';$videoDir=$base.'/video';$posterDir=$base.'/video_posters';
foreach([$videoDir,$posterDir] as $dir)if(!is_dir($dir)&&!mkdir($dir,0750,true)&&!is_dir($dir))nf_finish_reply(500,false,'Nie można utworzyć katalogu na serwerze.');
$filename=uid().'_'.bin2hex(random_bytes(20)).'.mp4';$path=$videoDir.'/'.$filename;
$dest=fopen($path,'wb');if(!$dest)nf_finish_reply(500,false,'Nie można utworzyć pliku filmu.');
$total=0;$err='';
for($i=0;$i<$parts;$i++){
 $chunkPath=$partsDir.'/'.sprintf('%03d',$i).'.part';
 if(!is_file($chunkPath)){$err='Brakuje części nr '.($i+1);break;}
 $size=filesize($chunkPath);$total+=$size;
 if($total>250*1024*1024){$err='Film przekracza limit 250 MB.';break;}
 $src=fopen($chunkPath,'rb');if(!$src){$err='Nie można odczytać części pliku.';break;}
 $copied=stream_copy_to_stream($src,$dest);fclose($src);
 if($copied!==$size){$err='Błąd składania pliku.';break;}
}
fclose($dest);
if($err===''&&$total===0)$err='Pusty plik.';
if($err===''){
 $f=fopen($path,'rb');$header=$f?fread($f,12):'';if($f)fclose($f);
 if(substr($header,4,4)!=='ftyp')$err='To nie jest poprawny plik MP4.';
}
if($err!==''){@unlink($path);nf_finish_reply(422,false,$err);}
$poster=null;$posterFile=$_FILES['poster']??null;
if($posterFile&&$posterFile['error']!==UPLOAD_ERR_NO_FILE){
 if($posterFile['error']!==UPLOAD_ERR_OK||(int)$posterFile['size']>5*1024*1024){@unlink($path);nf_finish_reply(422,false,'Miniaturka musi mieć najwyżej 5 MB.');}
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($posterFile['tmp_name']);
 $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'][$mime]??null;
 if(!$ext){@unlink($path);nf_finish_reply(422,false,'Miniaturka musi być JPG, PNG, WEBP lub GIF.');}
 $poster=uid().'_'.bin2hex(random_bytes(18)).'.'.$ext;
 if(!move_uploaded_file($posterFile['tmp_name'],$posterDir.'/'.$poster)){@unlink($path);nf_finish_reply(500,false,'Nie można zapisać miniaturki.');}
}
try{
 run('INSERT INTO movies(user_id,title,director,genre,description,stored_name,poster_name,size) VALUES (?,?,?,?,?,?,?,?)',[uid(),$title,$director,$genre,$description,$filename,$poster,$total]);
 $id=(int)db()->lastInsertId();
 for($i=0;$i<$parts;$i++)@unlink($partsDir.'/'.sprintf('%03d',$i).'.part');@rmdir($partsDir);
 nf_finish_reply(200,true,'',url('z7/movie.php?id='.$id));
}catch(Throwable $ex){
 @unlink($path);if($poster)@unlink($posterDir.'/'.$poster);
 nf_finish_reply(500,false,'Nie udało się zapisać filmu do MySQL.');
}
