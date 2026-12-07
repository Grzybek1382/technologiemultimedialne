<?php
require_once __DIR__.'/bootstrap.php';
function genres():array {return ['pop','rock','classic','jazz','electronic dance','hip-hop','inne'];}
function song_query(array $filters=[]):array {
 $where=[];$params=[];
 if(!empty($filters['q'])){$where[]='(s.title LIKE ? OR s.artist LIKE ? OR s.lyrics LIKE ?)';$q='%'.$filters['q'].'%';array_push($params,$q,$q,$q);}
 if(!empty($filters['genre'])){$where[]='s.genre=?';$params[]=$filters['genre'];}
 if(!empty($filters['owner'])){$where[]='u.username LIKE ?';$params[]='%'.$filters['owner'].'%';}
 return run('SELECT s.*,u.username AS owner FROM songs s JOIN users u ON u.id=s.user_id'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY s.created_at DESC,s.id DESC LIMIT 150',$params)->fetchAll();
}
function cover(string $name,string $class='cover'):string {
 $h=hexdec(substr(md5($name),0,2))%360;
 return '<span class="'.e($class).'" style="--cover-hue:'.$h.'">'.e(mb_initial($name)).'</span>';
}
function play_button(array $song,string $text='▶',string $css='play-circle'): string {
 return '<button type="button" class="'.e($css).' play-now" data-song="'.(int)$song['id'].'" data-song-url="'.e(url('z6/stream.php').'?id='.$song['id']).'" data-title="'.e($song['title']).'" data-artist="'.e($song['artist']).'">'.e($text).'</button>';
}
function playlist_preview(array $pl):string {
 return '<div class="m-card">'.cover($pl['name']).'<div class="m-card-title">'.e($pl['name']).'</div><div class="m-card-sub">'.((int)$pl['is_public']?'publiczna':'prywatna').' · '.e($pl['track_count']??'0').' utworów</div><div class="m-card-actions"><a class="pill green-outline" href="'.e(url('z6/playlist.php').'?id='.$pl['id']).'">Otwórz</a> '.((int)$pl['user_id']===uid()?'<a class="pill" href="'.e(url('z6/playlist.php').'?id='.$pl['id']).'">Zarządzaj</a>':'').'</div></div>';
}
function playlist_rows(string $where,array $args=[]):array {
 return run('SELECT p.*,u.username,COUNT(ps.song_id) AS track_count FROM playlists p JOIN users u ON u.id=p.user_id LEFT JOIN playlist_songs ps ON ps.playlist_id=p.id WHERE '.$where.' GROUP BY p.id,u.username ORDER BY p.id DESC',$args)->fetchAll();
}
