<?php
require_once __DIR__.'/bootstrap.php';
function cloud_folder(int $id,int $owner): ?array {
 if($id===0)return ['id'=>0,'owner_id'=>$owner,'name'=>'Dysk','parent_id'=>null,'depth'=>0];
 return run('SELECT * FROM cloud_folders WHERE id=? AND owner_id=?',[$id,$owner])->fetch()?:null;
}
function folder_descendant(int $id,int $root):bool {
 for($i=0;$i<6&&$id>0;$i++){
  if($id===$root)return true;
  $r=run('SELECT parent_id FROM cloud_folders WHERE id=?',[$id])->fetch();
  if(!$r)return false;
  $id=(int)$r['parent_id'];
 }
 return false;
}
function cloud_can_read(array $file): bool {
 if((int)$file['owner_id']===uid())return true;
 if(run('SELECT id FROM cloud_shares WHERE file_id=? AND recipient_id=?',[$file['id'],uid()])->fetch())return true;
 $shares=run('SELECT folder_id FROM cloud_shares WHERE recipient_id=? AND owner_id=? AND folder_id IS NOT NULL',[uid(),$file['owner_id']])->fetchAll();
 foreach($shares as $s)if($file['folder_id']!==null&&folder_descendant((int)$file['folder_id'],(int)$s['folder_id']))return true;
 return false;
}
function folder_breadcrumb(int $id,int $owner):array {
 $result=[];
 while($id>0 && count($result)<6){$f=cloud_folder($id,$owner);if(!$f)break;$result[]=$f;$id=(int)$f['parent_id'];}
 return array_reverse($result);
}
function cloud_file_path(array $row):string {return dirname(__DIR__).'/storage/cloud/'.(int)$row['owner_id'].'/'.basename($row['stored_name']);}

/** Rozpoznawanie typów dostępnych do bezpiecznego podglądu. */
function cloud_preview_type(array $f): string {
 $name=strtolower((string)($f['name']??''));
 $ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));
 if(in_array($ext,['jpg','jpeg','png','webp','gif'],true))return 'image';
 if($ext==='pdf')return 'pdf';
 if(in_array($ext,['txt','log','csv','json','xml','md'],true))return 'text';
 if($ext==='mp3')return 'audio';
 if($ext==='mp4')return 'video';
 return '';
}
