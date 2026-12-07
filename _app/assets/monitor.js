(() => {
 'use strict';
 const soundKey='pw_monitor_sound';
 const label=document.getElementById('soundState'),toggle=document.getElementById('soundBtn'),test=document.getElementById('soundTest'),select=document.getElementById('soundChoice');
 const info=document.getElementById('monitorInfo');
 let enabled=localStorage.getItem(soundKey)!=='off';
 let choice=localStorage.getItem(soundKey+'_choice')||'1';
 let unlocked=false,waiting=false,lastAlarm=0,checkErrors=0,inFlight=false;
 let actx=null;
 const sources=window.MON_ALERTS||{};
 const banner=document.createElement('div');banner.className='mon-alert-banner';banner.setAttribute('role','status');banner.hidden=true;
 const content=document.querySelector('main');content?.insertBefore(banner,content.firstChild);
 function draw(){if(label)label.textContent=enabled?'włączone':'wyłączone';if(toggle)toggle.textContent=enabled?'Wyłącz':'Włącz';if(select)select.value=choice;}
 function notice(msg,active){banner.hidden=!active;if(active)banner.textContent=msg;}
 function synth(){
  try{const C=window.AudioContext||window.webkitAudioContext;if(!C)return;
   actx=actx||new C();actx.resume().catch(()=>{});
   const now=actx.currentTime;
   [0,.24,.48].forEach((delay)=>{const osc=actx.createOscillator(),gain=actx.createGain();osc.type='sine';osc.frequency.setValueAtTime(750,now+delay);osc.frequency.linearRampToValueAtTime(490,now+delay+.14);gain.gain.setValueAtTime(0.0001,now+delay);gain.gain.exponentialRampToValueAtTime(.12,now+delay+.018);gain.gain.exponentialRampToValueAtTime(.0001,now+delay+.19);osc.connect(gain);gain.connect(actx.destination);osc.start(now+delay);osc.stop(now+delay+.2);});
  }catch(e){}
 }
 function speak(message){
  if(!('speechSynthesis' in window)||!('SpeechSynthesisUtterance' in window))return;
  try{const utterance=new SpeechSynthesisUtterance(message);
    utterance.lang='pl-PL';utterance.rate=.94;utterance.volume=.8;
    const pl=window.speechSynthesis.getVoices().find(v=>v.lang.toLowerCase().startsWith('pl'));
    if(pl)utterance.voice=pl;
    window.speechSynthesis.cancel();window.speechSynthesis.speak(utterance);
  }catch(e){}
 }
 async function sound(force=false,message='Uwaga. Wykryto awarię usługi sieciowej.'){
  if(!force&&(!enabled||!unlocked||Date.now()-lastAlarm<30000))return;
  if(!force)lastAlarm=Date.now();
  const src=sources[choice]||sources['1'];
  if(!src){synth();speak(message);return;}
  try{const a=new Audio(src);a.volume=.65;await a.play();}catch(err){synth();}
  speak(message);
 }
 function unlock(){unlocked=true;try{const C=window.AudioContext||window.webkitAudioContext;if(C){actx=actx||new C();actx.resume().catch(()=>{});}}catch(e){} }
 document.addEventListener('pointerdown',unlock,{once:true});
 toggle?.addEventListener('click',()=>{unlock();enabled=!enabled;localStorage.setItem(soundKey,enabled?'on':'off');draw();if(enabled)sound(true,'Alarm dźwiękowy został włączony.');});
 select?.addEventListener('change',()=>{choice=select.value;localStorage.setItem(soundKey+'_choice',choice);unlock();sound(true,'Test alarmu monitorowania usług sieciowych.');});
 test?.addEventListener('click',()=>{unlock();sound(true,'Test alarmu monitorowania usług sieciowych.');});draw();
 const rawTitle=document.title;
 async function check(){
  if(!window.MON_URL||inFlight)return;
  inFlight=true;
  const controller=new AbortController(),id=setTimeout(()=>controller.abort(),25000);
  try{
    const response=await fetch(window.MON_URL,{cache:'no-store',credentials:'same-origin',signal:controller.signal});
    if(!response.ok)throw Error('HTTP '+response.status);
    const data=await response.json();if(!Array.isArray(data.items))throw Error('niepoprawna odpowiedź');
    checkErrors=0;
    for(const [id,key] of [['dash-total','total'],['dash-down','down'],['dash-fails','fails']]){
      const element=document.getElementById(id);if(element)element.textContent=String(data[key]??'–');
    }
    let hasAlarm=false,down=0;
    for(const item of data.items){
      if(!item.up){down++;if((item.down_seconds||0)>=40)hasAlarm=true;}
      const tr=document.querySelector('[data-mon-id="'+item.id+'"]');if(!tr)continue;
      const td=tr.querySelector('.mon-status');if(!td)continue;
      td.replaceChildren();
      const state=document.createElement('span');state.textContent=(item.up?'✓ Dostępna':'✕ Awaria')+(item.error?' ('+item.error+')':'')+' · '+(item.ip||'');
      td.append(state);td.className='mon-status '+(item.up?'status-up':((item.down_seconds||0)>=20?'status-down long-down':'status-down'));
      const tm=tr.querySelector('.mon-time'),fl=tr.querySelector('.mon-fails');if(tm)tm.textContent=item.time||'–';if(fl)fl.textContent=item.fails??0;
    }
    if(info)info.textContent='Ostatnia aktualizacja: '+data.checked+' · kontrola co 10 s';
    if(down){notice('⚠ '+down+' usług niedostępnych. Alarm dźwiękowy uruchomi się po 40 sekundach ciągłej awarii.'+(!unlocked?' Kliknij „Test dźwięku”, aby odblokować audio.':''),true);document.title='⚠ '+rawTitle;}
    else{notice('',false);document.title=rawTitle;}
    if(hasAlarm)sound(false,'Uwaga. Jedna lub więcej monitorowanych usług jest niedostępna od ponad czterdziestu sekund.');
  }catch(err){
    checkErrors++;
    if(info)info.textContent='Nie udało się sprawdzić stanu usług: '+err.message;
    notice('⚠ Utracono połączenie z serwerem monitorowania ('+checkErrors+' nieudanych prób). Sprawdź hosting lub internet.',true);
    document.title='⚠ '+rawTitle;
    if(checkErrors>=2)sound(false,'Uwaga. Brak połączenia z modułem monitorowania usług sieciowych.');
  }finally{clearTimeout(id);inFlight=false;}
 }
 check();if(window.MON_URL)setInterval(check,10000);
})();
