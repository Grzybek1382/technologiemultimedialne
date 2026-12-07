(() => {
 'use strict';
 const $=id=>document.getElementById(id),audio=$('audio');if(!audio)return;
 const toggle=$('pToggle'),prev=$('pPrev'),next=$('pNext'),auto=$('pAuto');
 const seek=$('pSeek'),title=$('pTitle'),artist=$('pArtist'),cur=$('pCurrent'),dur=$('pDuration'),art=$('pArt');
 let queue=[],index=-1,autoPlay=true,failed=new Set();
 const clock=t=>Number.isFinite(t)?Math.floor(t/60)+':'+String(Math.floor(t%60)).padStart(2,'0'):'0:00';
 const available=()=>Array.from(document.querySelectorAll('.play-now')).map(b=>({id:String(b.dataset.song||''),src:b.dataset.songUrl||'',title:b.dataset.title||'',artist:b.dataset.artist||''})).filter(x=>x.id&&x.src);
 function setMessage(message){if(artist)artist.textContent=message;}
 function switchTrack(i){
  if(!queue.length){setMessage('Brak utworów. Dodaj MP3 do playlisty.');return;}
  index=(i+queue.length)%queue.length;
  const song=queue[index];
  if(title)title.textContent=song.title;
  if(artist)artist.textContent=song.artist+' · '+(index+1)+' / '+queue.length;
  if(art)art.textContent=(song.title||'♫').charAt(0).toUpperCase();
  if(cur)cur.textContent='0:00';if(dur)dur.textContent='0:00';if(seek)seek.value='0';
  audio.src=song.src;audio.load();
  audio.play().then(()=>{if(toggle)toggle.textContent='Ⅱ';}).catch(err=>{
    if(toggle)toggle.textContent='▶';
    if(err.name==='NotAllowedError')setMessage('Kliknij ▶, aby zezwolić na dźwięk.');
    else setMessage('Nie udało się odtworzyć pliku MP3.');
  });
 }
 function startQueue(i){queue=available();failed.clear();switchTrack(i);}
 document.addEventListener('click',ev=>{const button=ev.target.closest('.play-now');if(!button)return;const availableNow=available();const pos=availableNow.findIndex(s=>s.id===String(button.dataset.song));queue=availableNow;failed.clear();switchTrack(Math.max(0,pos));});
 $('playAll')?.addEventListener('click',()=>startQueue(0));
 toggle?.addEventListener('click',()=>{
  if(!audio.getAttribute('src')){startQueue(0);return;}
  if(audio.paused){audio.play().catch(()=>setMessage('Kliknij ponownie, aby uruchomić odtwarzanie.'));}else audio.pause();
 });
 prev?.addEventListener('click',()=>{if(queue.length){failed.clear();switchTrack(index-1);}else startQueue(0);});
 next?.addEventListener('click',()=>{if(queue.length){failed.clear();switchTrack(index+1);}else startQueue(0);});
 auto?.addEventListener('click',()=>{autoPlay=!autoPlay;auto.setAttribute('aria-pressed',String(autoPlay));auto.textContent='Autoplay: '+(autoPlay?'WŁ.':'WYŁ.');});
 function advance(){if(!autoPlay||queue.length<2){if(toggle)toggle.textContent='▶';return;}
  const nextIndex=index+1;
  if(nextIndex>=queue.length){setMessage('Zakończono odtwarzanie playlisty.');if(toggle)toggle.textContent='▶';return;}
  switchTrack(nextIndex);
 }
 audio.addEventListener('ended',advance);
 audio.addEventListener('error',()=>{
  const song=queue[index];if(!song)return;
  if(failed.has(song.id))return;
  failed.add(song.id);
  setMessage('Błąd pliku MP3: '+song.title);
  // Jeden wadliwy plik nie może zatrzymać całej playlisty.
  if(autoPlay&&index+1<queue.length){setTimeout(()=>switchTrack(index+1),500);}
 });
 audio.addEventListener('play',()=>{if(toggle)toggle.textContent='Ⅱ';});
 audio.addEventListener('pause',()=>{if(toggle)toggle.textContent='▶';});
 audio.addEventListener('timeupdate',()=>{if(cur)cur.textContent=clock(audio.currentTime);if(dur)dur.textContent=clock(audio.duration);if(seek)seek.value=Number.isFinite(audio.duration)&&audio.duration>0?String(100*audio.currentTime/audio.duration):'0';});
 seek?.addEventListener('input',()=>{if(Number.isFinite(audio.duration)&&audio.duration>0)audio.currentTime=Number(seek.value)/100*audio.duration;});
})();
