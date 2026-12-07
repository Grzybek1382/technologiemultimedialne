<?php
require __DIR__.'/../_app/netflix.php';nf_guard();
$id=(int)($_GET['id']??0);$mid=$id;$playlist=(int)($_GET['playlist']??0);$m=nf_movie($id);
if(!$m){http_response_code(404);exit('Film nie istnieje.');}
if($playlist){
 $pl=run('SELECT id,user_id,is_public FROM movie_playlists WHERE id=?',[$playlist])->fetch();
 if(!$pl||((int)$pl['user_id']!==uid()&&!(int)$pl['is_public'])){http_response_code(404);exit('Playlista nie istnieje lub jest prywatna.');}
 $queue=run('SELECT m.*,u.username owner FROM movie_playlist_items i JOIN movies m ON m.id=i.movie_id JOIN users u ON u.id=m.user_id WHERE i.playlist_id=? ORDER BY i.added_at ASC,i.movie_id ASC',[$playlist])->fetchAll();
 $qIds=array_map(fn($r)=>(int)$r['id'],$queue);if(!in_array($id,$qIds,true)){http_response_code(404);exit('Filmu nie ma w tej playliście.');}
}else{
 $queue=nf_movies('','','popular',200);
 if(!$queue)$queue=[$m];
}
$ids=array_map(fn($x)=>(int)$x['id'],$queue);$index=array_search($mid,$ids,true);
if($index===false){array_unshift($queue,$m);$ids=array_map(fn($x)=>(int)$x['id'],$queue);$index=0;}
$prefix=$playlist?'playlist='.$playlist.'&':'';
$next=isset($queue[$index+1])?url('z7/play.php?'.$prefix.'id='.$queue[$index+1]['id']):'';
$prev=isset($queue[$index-1])?url('z7/play.php?'.$prefix.'id='.$queue[$index-1]['id']):'';
$progress=run('SELECT seconds_watched,duration_seconds FROM movie_progress WHERE user_id=? AND movie_id=?',[uid(),$mid])->fetch();
run('UPDATE movies SET views=views+1 WHERE id=?',[$mid]);
nf_head('Odtwarzanie: '.$m['title'],'select');
echo '<main class="nf-container">';nf_heading('Katalog filmów','Odtwarzanie z kolejki · '.count($queue).' filmów');
echo '<div class="nf-two-col"><section class="nf-watch-area"><video class="nf-player" id="nfVideo" controls playsinline preload="auto" data-autoplay="1" src="'.e(url('z7/stream.php?id='.$mid)).'" '.(!empty($m['poster_name'])?'poster="'.e(url('z7/poster.php?id='.$mid)).'"':'').' data-movie-id="'.$mid.'" data-csrf="'.e(csrf()).'" data-progress-url="'.e(url('z7/progress.php')).'" data-resume="'.e($playlist?0:($progress['seconds_watched']??0)).'" data-next-url="'.e($next).'">Twoja przeglądarka nie obsługuje wideo HTML5.</video><h2 class="nf-player-title">'.e($m['title']).'</h2><div class="nf-watch-meta">'.e($m['director']).' · '.e($m['genre']).' · '.e($m['owner']).' · '.($index+1).'/'.count($queue).'</div><p>'.nl2br(e($m['description']?:'Film z katalogu myNetflix.')).'</p><div class="nf-form-actions"><button type="button" class="nf-btn red" id="nfPlayButton">▶ Odtwórz</button>'.'<button type="button" id="nfPreviousButton" class="nf-btn"'.($prev?'':' disabled').'>⏮ Poprzedni</button>'.'<button type="button" id="nfNextButton" class="nf-btn"'.($next?'':' disabled').'>Następny ⏭</button>'.'<a class="nf-btn" href="'.e(url('z7/select.php')).'">▦ Katalog</a><a class="nf-btn" href="'.e(url('z7/playlists.php')).'">☷ Playlisty</a></div></section>';
echo '<aside class="nf-queue"><h3>Kolejka <small style="float:right;color:#aaa;font-size:11px">auto-next</small></h3>';
foreach($queue as $i=>$item){echo '<a data-nf-queue-index="'.$i.'" class="'.((int)$item['id']===$mid?'current':'').'" href="'.e(url('z7/play.php?'.$prefix.'id='.$item['id'])).'"><span class="nf-queue-index">'.($i+1).'</span>'.nf_art($item).'<span class="nf-queue-title"><b>'.e($item['title']).'</b><small>'.e($item['director']).'</small></span></a>';}
echo '</aside></div>';
$clientQueue=[];
foreach($queue as $item){
 $clientQueue[]=[
  'id'=>(int)$item['id'],
  'src'=>url('z7/stream.php?id='.(int)$item['id']),
  'poster'=>!empty($item['poster_name'])?url('z7/poster.php?id='.(int)$item['id']):'',
  'title'=>(string)$item['title'],
  'director'=>(string)$item['director'],
  'genre'=>(string)$item['genre'],
  'owner'=>(string)$item['owner'],
  'description'=>(string)($item['description']?:'Film z katalogu myNetflix.'),
  'page'=>url('z7/play.php?'.$prefix.'id='.(int)$item['id'])
 ];
}
echo '<script type="application/json" id="nfPlayerQueue">'.json_encode(['items'=>$clientQueue,'index'=>(int)$index],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE).'</script>';
echo '<div class="nf-playback-settings"><label><input type="checkbox" id="nfAutoNext" checked> Automatycznie odtwarzaj kolejne filmy</label><button type="button" id="nfResumeButton" class="nf-btn red" hidden>▶ Uruchom film</button></div>';
echo '<p id="nfPlayState" class="nf-help" aria-live="polite">Uruchamianie odtwarzacza…</p>';
echo '</main>';nf_foot();
