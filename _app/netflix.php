<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';

function nf_genres():array {return ['akcja','animacja','dokument','dramat','fantasy','horror','komedia','kryminał','przygodowy','science fiction','serial','thriller','inne'];}
function nf_log(string $event='wizyta',string $name=''):void {
 try {
  run('INSERT INTO movie_visits(user_id,login_name,event,ip,browser,lang) VALUES(?,?,?,?,?,?)',[
   uid()?:null, $name!==''?$name:(user()['username']??null),$event,
   ip_addr(),browser_name((string)($_SERVER['HTTP_USER_AGENT']??'')),
   substr((string)($_SERVER['HTTP_ACCEPT_LANGUAGE']??'-'),0,40)
  ]);
 }catch(Throwable $ex) { /* nie blokuj aplikacji jeśli historia jest niedostępna */ }
}
function nf_movie(int $id):?array {
 return run('SELECT m.*,u.username owner FROM movies m JOIN users u ON u.id=m.user_id WHERE m.id=?',[$id])->fetch()?:null;
}
function nf_movies(string $search='',string $genre='',string $order='recent',int $limit=150):array {
 $where=[];$params=[];
 if($search!==''){$where[]='(m.title LIKE ? OR m.director LIKE ? OR m.description LIKE ?)';$s='%'.$search.'%';array_push($params,$s,$s,$s);}
 if($genre!==''&&in_array($genre,nf_genres(),true)){$where[]='m.genre=?';$params[]=$genre;}
 $sql='SELECT m.*,u.username owner FROM movies m JOIN users u ON m.user_id=u.id';
 if($where)$sql.=' WHERE '.implode(' AND ',$where);
 $sql.=' ORDER BY '.($order==='popular'?'m.views DESC,m.id DESC':($order==='oldest'?'m.created_at ASC,m.id ASC':'m.created_at DESC,m.id DESC'));
 return run($sql.' LIMIT '.max(1,min(200,$limit)),$params)->fetchAll();
}
function nf_is_fav(int $id):bool {if(!uid())return false;return (bool)run('SELECT 1 FROM movie_favorites WHERE user_id=? AND movie_id=?',[uid(),$id])->fetchColumn();}
function nf_progress_percent(int $id):float {
 static $cache=null;
 if(!uid())return 0;
 if($cache===null){
  $cache=[];
  foreach(run('SELECT movie_id,seconds_watched,duration_seconds FROM movie_progress WHERE user_id=?',[uid()])->fetchAll() as $row){
   $d=(float)$row['duration_seconds'];$cache[(int)$row['movie_id']]=$d>0?max(0,min(100,100*(float)$row['seconds_watched']/$d)):0;
  }
 }
 return $cache[$id]??0;
}
function nf_art(array $movie,string $class='nf-cover',bool $withTitle=false):string {
 $h=hexdec(substr(hash('sha256',$movie['title']),0,2))%360;
 $letter=mb_initial($movie['title']);
 $out='<div class="'.e($class).'" style="--nf-hue:'.$h.'">';
 if(!empty($movie['poster_name']))$out.='<img loading="lazy" src="'.e(url('z7/poster.php?id='.$movie['id'])).'" alt="Okładka: '.e($movie['title']).'">';
 else $out.='<span class="nf-cover-letter">'.e($letter).'</span><span class="nf-cover-watermark">MYNETFLIX</span>';
 if($withTitle)$out.='<span class="nf-cover-title">'.e($movie['title']).'</span>';
 return $out.'</div>';
}
function nf_playlists(string $where='1=1',array $args=[]):array {
 return run('SELECT p.*,u.username owner,COUNT(i.movie_id) cnt FROM movie_playlists p JOIN users u ON u.id=p.user_id LEFT JOIN movie_playlist_items i ON i.playlist_id=p.id WHERE '.$where.' GROUP BY p.id,u.username ORDER BY p.id DESC',$args)->fetchAll();
}
function nf_movie_card(array $m,int $rank=0):string {
 $id=(int)$m['id'];$mine=(int)$m['user_id']===uid();
 $out='<article class="nf-movie-card"><a class="nf-card-poster" href="'.e(url('z7/play.php?id='.$id)).'">'.nf_art($m).'</a>';
 if($rank)$out.='<span class="nf-rank">'.$rank.'</span>';
 $out.='<div class="nf-card-buttons"><a title="Odtwórz" class="nf-iconbutton nf-white" href="'.e(url('z7/play.php?id='.$id)).'">▶</a><a title="Informacje" class="nf-iconbutton" href="'.e(url('z7/movie.php?id='.$id)).'">ⓘ</a>';
 $out.='<form method="post" action="'.e(url('z7/favorite.php')).'">'.csrf_field().'<input type="hidden" name="id" value="'.$id.'"><button type="submit" class="nf-iconbutton" title="Dodaj/usuń z Mojej listy">'.(nf_is_fav($id)?'✓':'+').'</button></form></div>';
 $out.='<div class="nf-card-foot"><strong>'.e($m['title']).'</strong><small>'.e($m['director']).' · '.e($m['genre']).'</small>';
 $progress=nf_progress_percent($id);
 if($progress>0)$out.='<div class="nf-card-progress"><span style="width:'.round($progress,1).'%"></span></div>';
 $out.='</div></article>';
 return $out;
}
function nf_head(string $title,string $active=''):void {
 $me=user();nf_log();log_visit();
 echo '<!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#0b0b0c"><title>'.e($title).' – myNetflix | Patryk Wajer</title><link rel="stylesheet" href="'.e(url('_app/assets/netflix.css')).'?v=autonext-20261123-2"></head><body class="nf-body">';
 echo '<header class="nf-header"><div class="nf-header-inner"><a class="nf-logo" href="'.e(url('z7/index.php')).'"><span class="nf-logo-block">N</span><span>my<b>Netflix</b></span></a><nav class="nf-nav" aria-label="Główne menu">';
 $items=$me?[['index','Strona główna'],['select','Filmy'],['playlists','Moja lista'],['upload','Wgraj film'],['goscie','Logowania']]:[['login','Logowanie'],['register','Rejestracja']];
 foreach($items as [$path,$label])echo '<a class="'.($active===$path?'active':'').'" href="'.e(url('z7/'.$path.'.php')).'">'.e($label).'</a>';
 echo '</nav><div class="nf-header-right">';
 if($me){echo '<form class="nf-search" action="'.e(url('z7/select.php')).'" method="get"><input name="q" placeholder="Szukaj po tytule filmu" aria-label="Szukaj filmu" value="'.e($_GET['q']??'').'"><button title="Szukaj">⌕</button></form><span class="nf-user-icon">'.e(mb_initial($me['username'])).'</span><a class="nf-exit" href="'.e(url('z7/logout.php')).'">Wyloguj</a>';}else echo '<span class="nf-guest">Gość</span>';
 echo '</div></div></header>';
 if(!empty($_SESSION['nf_flash'])){foreach($_SESSION['nf_flash'] as [$msg,$kind])echo '<div class="nf-notice '.e($kind).'">'.e($msg).'</div>';unset($_SESSION['nf_flash']);}
}
function nf_foot():void {pw_guest_client_script();echo '<footer class="nf-footer">myNetflix · Zadanie 7 · Patryk Wajer <a href="'.e(url('index.php')).'">Lista zadań</a></footer><script src="'.e(url('_app/assets/netflix.js')).'?v=autonext-20261123-2" defer></script></body></html>';}
function nf_flash(string $msg,string $kind='ok'):void {$_SESSION['nf_flash'][]=[$msg,$kind];}
function nf_guard():void {must_login('z7/login.php');}
function nf_heading(string $title,string $subtitle=''):void {echo '<div class="nf-page-heading"><h1>'.e($title).'</h1>'.($subtitle!==''?'<p>'.e($subtitle).'</p>':'').'</div>';}
function nf_duration(int $sec):string {return floor($sec/60).':'.str_pad((string)($sec%60),2,'0',STR_PAD_LEFT);}
function nf_referer(string $fallback='z7/select.php'):string {
 $r=(string)($_SERVER['HTTP_REFERER']??'');
 $path=(string)parse_url($r,PHP_URL_PATH);
 $host=(string)parse_url($r,PHP_URL_HOST);
 $current=(string)($_SERVER['HTTP_HOST']??'');
 $base=(string)parse_url(url('z7/'),PHP_URL_PATH);
 if($r!==''&&$path!==''&&$host!==''&&strcasecmp($host,explode(':',$current)[0])===0&&str_starts_with($path,$base)){
  $query=(string)parse_url($r,PHP_URL_QUERY);
  return $path.($query!==''?'?'.$query:'');
 }
 return url($fallback);
}
