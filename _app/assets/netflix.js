// myNetflix – jeden odtwarzacz dla calej kolejki, bez nawigowania miedzy filmami.
(() => {
 'use strict';
 const all = selector => Array.from(document.querySelectorAll(selector));
 all('[data-nf-scroll]').forEach(button => button.addEventListener('click', () => {
  const target = document.getElementById(button.dataset.nfScroll);
  if (target) target.scrollBy({left: Number(button.dataset.direction || 1) * target.clientWidth * .82, behavior: 'smooth'});
 }));

 const video = document.getElementById('nfVideo');
 if (video) {
  const status = document.getElementById('nfPlayState');
  const resumeButton = document.getElementById('nfResumeButton');
  const playButton = document.getElementById('nfPlayButton');
  const autoNext = document.getElementById('nfAutoNext');
  const previousButton = document.getElementById('nfPreviousButton');
  const nextButton = document.getElementById('nfNextButton');
  const progressEndpoint = video.dataset.progressUrl;
  const token = video.dataset.csrf;
  const queueTag = document.getElementById('nfPlayerQueue');
  let queue = [];
  let queueIndex = 0;
  let changeId = 0;
  let loadingClip = false;
  let lastSavedAt = 0;
  let pendingReadyCleanup = null;
  try {
   const q = JSON.parse(queueTag?.textContent || '{}');
   if (Array.isArray(q.items)) queue = q.items.filter(x => x && Number.isInteger(x.id) && typeof x.src === 'string');
   const index = Number(q.index);
   queueIndex = Number.isInteger(index) && index >= 0 && index < queue.length ? index : 0;
  } catch (_) { /* Przy uszkodzonej kolejce nadal działa natywny odtwarzacz. */ }

  const setStatus = text => { if (status) status.textContent = text; };
  const showResume = (show, label = '▶ Uruchom film') => {
   if (resumeButton) { resumeButton.hidden = !show; resumeButton.textContent = label; }
  };
  const refreshButtons = () => {
   if (previousButton) previousButton.disabled = queueIndex <= 0;
   if (nextButton) nextButton.disabled = queueIndex + 1 >= queue.length;
  };
  refreshButtons();

  function saveProgress() {
   if (!Number.isFinite(video.duration) || video.duration <= 0 || !progressEndpoint) return;
   const movieId = Number(video.dataset.movieId);
   if (!Number.isInteger(movieId) || movieId < 1) return;
   const position = Number(video.currentTime) || 0;
   const body = new URLSearchParams({csrf:token, id:String(movieId), seconds:String(Math.min(position,video.duration)), duration:String(video.duration)});
   fetch(progressEndpoint,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'}, body, credentials:'same-origin', keepalive:true}).catch(() => {});
  }

  video.addEventListener('loadedmetadata', () => {
   const resumeAt = Number(video.dataset.resume || 0);
   video.dataset.resume = '0';
   if (Number.isFinite(resumeAt) && resumeAt > 3 && Number.isFinite(video.duration) && resumeAt < video.duration - 8) {
    try { video.currentTime = resumeAt; } catch (_) {}
   }
  });
  video.addEventListener('timeupdate', () => {
   if (video.currentTime - lastSavedAt >= 10 || video.currentTime < lastSavedAt - 1) {
    lastSavedAt = video.currentTime;
    saveProgress();
   }
  });
  video.addEventListener('pause', () => { if (!loadingClip) saveProgress(); });
  window.addEventListener('pagehide', saveProgress);
  video.addEventListener('playing', () => {
   loadingClip = false;
   showResume(false);
   const title = queue[queueIndex]?.title;
   if (title) setStatus('Odtwarzanie: ' + title + ' · Kolejny film uruchomi się automatycznie.');
  });

  // Czekamy na pierwsze dane wideo przed wywołaniem play().
  // Zapobiega to wyścigowi video.load()/play() przy zmianie MP4.
  function waitUntilReady(requestId) {
   if (video.readyState >= HTMLMediaElement.HAVE_CURRENT_DATA) return Promise.resolve(true);
   return new Promise(resolve => {
    let completed = false;
    const done = ok => {
     if (completed) return;
     completed = true;
     video.removeEventListener('loadeddata', ready);
     video.removeEventListener('canplay', ready);
     video.removeEventListener('error', failed);
     clearTimeout(timer);
     if (pendingReadyCleanup === cancel) pendingReadyCleanup = null;
     resolve(ok);
    };
    const ready = () => done(true);
    const failed = () => done(false);
    const cancel = () => done(false);
    const timer = setTimeout(() => done(false), 20000);
    video.addEventListener('loadeddata', ready, {once:true});
    video.addEventListener('canplay', ready, {once:true});
    video.addEventListener('error', failed, {once:true});
    pendingReadyCleanup = cancel;
    if (requestId !== changeId) done(false);
    else if (video.readyState >= HTMLMediaElement.HAVE_CURRENT_DATA) done(true);
   });
  }

  async function attemptPlay(requestId, message) {
   if (requestId !== changeId) return;
   try {
    await video.play();
    if (requestId === changeId) {
     loadingClip = false;
     showResume(false);
     if (message) setStatus(message);
    }
   } catch (err) {
    if (requestId !== changeId) return;
    loadingClip = false;
    if (err && err.name === 'NotAllowedError') {
     setStatus('Przeglądarka zablokowała automatyczne odtwarzanie z dźwiękiem. Kliknij przycisk poniżej jeden raz; dalsze filmy odtworzą się kolejno.');
     showResume(true, '▶ Zezwól na odtwarzanie');
    } else {
     const detail = err && err.name === 'NotSupportedError' ? 'Nieobsługiwany kodek MP4.' : 'Nie udało się uruchomić filmu.';
     setStatus(detail + ' Sprawdź plik na serwerze lub kliknij Odtwórz ponownie.');
     showResume(true, '▶ Spróbuj ponownie');
    }
   }
  }

  function updateMovieView(item) {
   document.querySelector('.nf-player-title')?.replaceChildren(document.createTextNode(item.title || 'Film'));
   const meta = document.querySelector('.nf-watch-meta');
   if (meta) meta.textContent = [item.director, item.genre, item.owner, (queueIndex + 1) + '/' + queue.length].filter(Boolean).join(' · ');
   const desc = document.querySelector('.nf-watch-area > p');
   if (desc) desc.textContent = item.description || 'Film z katalogu myNetflix.';
   all('[data-nf-queue-index]').forEach(link => link.classList.toggle('current', Number(link.dataset.nfQueueIndex) === queueIndex));
   refreshButtons();
   if (item.page) {
    try { history.replaceState(null, '', item.page); } catch (_) {}
   }
   document.title = (item.title || 'Odtwarzanie') + ' – myNetflix | Patryk Wajer';
  }

  async function switchTo(index) {
   if (index < 0 || index >= queue.length) return;
   const requestId = ++changeId;
   if (pendingReadyCleanup) pendingReadyCleanup();
   saveProgress();
   loadingClip = true;
   showResume(false);
   const item = queue[index];
   queueIndex = index;
   video.pause();
   video.dataset.movieId = String(item.id);
   video.dataset.resume = '0'; // kolejne filmy playlisty od początku
   lastSavedAt = 0;
   if (item.poster) video.poster = item.poster;
   else video.removeAttribute('poster');
   video.src = item.src;
   video.preload = 'auto';
   video.load();
   updateMovieView(item);
   setStatus('Ładowanie kolejnego filmu: ' + item.title + '…');
   const ready = await waitUntilReady(requestId);
   if (requestId !== changeId) return;
   if (!ready) {
    loadingClip = false;
    setStatus('Nie udało się wczytać filmu: ' + item.title + '. Sprawdź, czy MP4 jest dostępny na serwerze.');
    showResume(true, '▶ Ponów odtwarzanie');
    return;
   }
   await attemptPlay(requestId, 'Odtwarzanie: ' + item.title + ' · Auto-next włączone.');
  }

  video.addEventListener('ended', () => {
   saveProgress();
   if (autoNext && !autoNext.checked) { setStatus('Film zakończony. Automatyczne odtwarzanie jest wyłączone.'); return; }
   if (!queue.length || queueIndex + 1 >= queue.length) { setStatus('Koniec playlisty.'); return; }
   void switchTo(queueIndex + 1);
  });
  video.addEventListener('error', () => {
   if (loadingClip) return; // obsługa w waitUntilReady
   setStatus('Błąd pliku wideo lub połączenia. Spróbuj ponownie albo wybierz następny film.');
   showResume(true, '▶ Spróbuj ponownie');
  });
  if (previousButton) previousButton.addEventListener('click', () => { void switchTo(queueIndex - 1); });
  if (nextButton) nextButton.addEventListener('click', () => { void switchTo(queueIndex + 1); });
  all('[data-nf-queue-index]').forEach(link => link.addEventListener('click', ev => {
   if (ev.button !== 0 || ev.ctrlKey || ev.metaKey || ev.shiftKey || ev.altKey) return;
   ev.preventDefault();
   void switchTo(Number(link.dataset.nfQueueIndex));
  }));
  if (playButton) playButton.addEventListener('click', () => {
   void attemptPlay(changeId, 'Odtwarzanie uruchomione. Kolejne filmy wystartują automatycznie.');
  });
  if (resumeButton) resumeButton.addEventListener('click', () => {
   // Kliknięcie daje przeglądarce wymagane uprawnienie do odtwarzania z dźwiękiem.
   if (video.error || video.networkState === HTMLMediaElement.NETWORK_NO_SOURCE) {
    video.load();
   }
   void attemptPlay(changeId, 'Odtwarzanie wznowione. Kolejne filmy wystartują automatycznie.');
  });
  if (autoNext) autoNext.addEventListener('change', () => {
   setStatus(autoNext.checked ? 'Automatyczne odtwarzanie kolejnych filmów: włączone.' : 'Automatyczne odtwarzanie kolejnych filmów: wyłączone.');
  });

  // Wejście na stronę przez „▶ Odtwórz” lub „▶ Odtwórz playlistę”.
  // Na hostach pozwalających na autoplay film rusza od razu;
  // w pozostałych pokazujemy czytelny przycisk odblokowania.
  if (video.dataset.autoplay === '1') {
   const initialRequest = changeId;
   setStatus('Uruchamianie pierwszego filmu…');
   void waitUntilReady(initialRequest).then(ready => {
    if (initialRequest !== changeId) return;
    if (ready) void attemptPlay(initialRequest, 'Odtwarzanie rozpoczęte. Kolejne filmy wystartują automatycznie.');
    else {
     setStatus('Film nie jest gotowy do odtwarzania. Sprawdź plik MP4 i spróbuj ponownie.');
     showResume(true, '▶ Spróbuj ponownie');
    }
   });
  }
 }

 const upload = document.getElementById('nfUpload');
 if (upload) {
  const progress = document.getElementById('nfUploadProgress');
  const status = document.getElementById('nfUploadStatus');
  const btn = document.getElementById('nfUploadButton');
  upload.addEventListener('submit', async ev => {
   ev.preventDefault();
   const file = upload.elements.mp4.files?.[0];
   if (!file) { status.textContent = 'Wybierz plik MP4.'; return; }
   if (file.size > 250*1024*1024) { status.textContent = 'Plik może mieć najwyżej 250 MB.'; return; }
   if (file.size === 0) { status.textContent = 'Plik jest pusty.'; return; }
   if (!/\.mp4$/i.test(file.name)) { status.textContent = 'Wybierz plik .mp4.'; return; }
   const uid = Array.from(crypto.getRandomValues(new Uint8Array(16))).map(n => n.toString(16).padStart(2,'0')).join('');
   const chunkSize = 1536*1024;
   const count = Math.ceil(file.size/chunkSize);
   const csrf = upload.querySelector('[name=csrf]').value;
   const chunkUrl = upload.dataset.chunkUrl;
   const finishUrl = upload.dataset.finishUrl;
   btn.disabled = true;
   progress.hidden = false;
   status.textContent = 'Trwa wysyłanie…';
   try {
    for (let i = 0; i < count; i++) {
     const form = new FormData();
     form.append('csrf', csrf);form.append('upload_id', uid);form.append('part', String(i));form.append('parts', String(count));
     form.append('chunk', file.slice(i*chunkSize, Math.min((i+1)*chunkSize,file.size)), 'part.bin');
     const res = await fetch(chunkUrl,{method:'POST',body:form,credentials:'same-origin'});
     let result;
     try { result = await res.json(); } catch (_) { throw Error('Serwer zwrócił błąd HTTP ' + res.status + '.'); }
     if (!res.ok || !result.ok) throw Error(result.error || 'Błąd zapisu części pliku.');
     progress.value = Math.round((i+1)*90/count);
     status.textContent = 'Wysłano ' + (i+1) + ' z ' + count + ' części (' + progress.value + '%).';
    }
    const form = new FormData(upload);form.delete('mp4');form.append('upload_id',uid);form.append('parts', String(count));
    status.textContent = 'Zapisywanie filmu do katalogu…';
    const res = await fetch(finishUrl,{method:'POST',body:form,credentials:'same-origin'});
    let data;
    try { data = await res.json(); } catch (_) { throw Error('Błąd odpowiedzi serwera przy zapisywaniu.'); }
    if (!res.ok || !data.ok) throw Error(data.error || 'Błąd zapisu filmu.');
    progress.value = 100;
    status.textContent = 'Film został dodany.';
    window.location.href = data.url;
   } catch (err) { status.textContent = err.message; btn.disabled = false; }
  });
 }
})();
