<?php
require __DIR__.'/../_app/netflix.php';
header('Content-Type: application/json; charset=utf-8');
function nf_reply(int $status,bool $ok,string $err=''):never {http_response_code($status);echo json_encode(['ok'=>$ok,'error'=>$err],JSON_UNESCAPED_UNICODE);exit;}
if(!user())nf_reply(401,false,'Najpierw się zaloguj.');
if(!is_post())nf_reply(405,false,'Wymagana metoda POST.');
if(!hash_equals(csrf(),(string)($_POST['csrf']??'')))nf_reply(419,false,'Błąd sesji. Odśwież stronę.');
$uploadId=(string)($_POST['upload_id']??'');$part=filter_var($_POST['part']??null,FILTER_VALIDATE_INT);$parts=filter_var($_POST['parts']??null,FILTER_VALIDATE_INT);
if(!preg_match('/^[a-f0-9]{32}$/D',$uploadId)||$part===false||$parts===false||$parts<1||$parts>170||$part<0||$part>=$parts)nf_reply(422,false,'Niepoprawny numer lub identyfikator części.');
$f=$_FILES['chunk']??null;
if(!$f||$f['error']!==UPLOAD_ERR_OK||(int)$f['size']<1||(int)$f['size']>2*1024*1024)nf_reply(422,false,'Niepoprawna część pliku (max 2 MB).');
$folder=dirname(__DIR__).'/storage/video_chunks/'.uid().'/'.$uploadId;
if(!is_dir($folder)&&!mkdir($folder,0750,true)&&!is_dir($folder))nf_reply(500,false,'Nie można zapisać części na serwerze.');
$dest=$folder.'/'.sprintf('%03d',$part).'.part';
if(!move_uploaded_file($f['tmp_name'],$dest))nf_reply(500,false,'Błąd zapisu danych.');
nf_reply(200,true);
