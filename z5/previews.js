/** MyCloud Z5: podgląd tekstów, PDF, obrazów, MP3 i MP4 bez opuszczania dysku. */
(() => {
  'use strict';
  const dlg = document.getElementById('cloudPreviewDialog');
  const media = document.getElementById('cloudPreviewMedia');
  const title = document.getElementById('cloudPreviewTitle');
  const hint = document.getElementById('cloudPreviewHint');
  const download = document.getElementById('cloudPreviewDownload');
  if (!dlg || !media || !title) return;

  let aborter = null;
  const stop = () => {
    aborter?.abort();
    aborter = null;
    media.querySelectorAll('audio, video').forEach(item => {
      item.pause();
      item.removeAttribute('src');
      item.load();
    });
    media.replaceChildren();
  };
  const close = () => {
    if (dlg.open) dlg.close();
    stop();
  };
  document.getElementById('cloudPreviewClose')?.addEventListener('click', close);
  dlg.addEventListener('click', event => { if (event.target === dlg) close(); });
  dlg.addEventListener('close', stop);

  const note = text => { if (hint) hint.textContent = text; };
  const message = text => {
    const p = document.createElement('p');
    p.className = 'cloud-preview-message';
    p.textContent = text;
    media.replaceChildren(p);
  };
  const decodeText = buffer => {
    const bytes = new Uint8Array(buffer);
    try {
      if (bytes.length >= 2 && bytes[0] === 0xFF && bytes[1] === 0xFE)
        return new TextDecoder('utf-16le').decode(buffer);
      if (bytes.length >= 2 && bytes[0] === 0xFE && bytes[1] === 0xFF)
        return new TextDecoder('utf-16be').decode(buffer);
      return new TextDecoder('utf-8', {fatal: true}).decode(buffer);
    } catch {
      // Część plików tekstowych zapisano w Windows-1250.
      try { return new TextDecoder('windows-1250').decode(buffer); }
      catch { return new TextDecoder('utf-8').decode(buffer); }
    }
  };

  async function openPreview(button) {
    const kind = button.dataset.kind;
    const src = button.dataset.preview;
    const name = button.dataset.name || 'Plik';
    if (!src || !['image', 'text', 'pdf', 'audio', 'video'].includes(kind)) return;
    stop();
    title.textContent = name;
    note('Podgląd wewnątrz MyCloud');
    const id = new URL(src, window.location.href).searchParams.get('id');
    if (download) download.href = id ? `${new URL('download.php', window.location.href).pathname}?id=${encodeURIComponent(id)}` : src;
    if (typeof dlg.showModal === 'function') dlg.showModal();
    else { window.open(src, '_blank', 'noopener,noreferrer'); return; }

    if (kind === 'text') {
      note('Plik tekstowy · przewijaj, aby zobaczyć całą zawartość');
      message('Wczytywanie zawartości pliku…');
      aborter = new AbortController();
      try {
        const response = await fetch(src, {credentials:'same-origin',cache:'no-store',signal:aborter.signal});
        if (!response.ok) throw new Error('HTTP ' + response.status);
        const body = await response.arrayBuffer();
        if (!dlg.open) return;
        const pre = document.createElement('pre');
        pre.className = 'cloud-text-view';
        pre.textContent = decodeText(body);
        media.replaceChildren(pre);
      } catch (error) {
        if (error.name !== 'AbortError' && dlg.open)
          message('Nie udało się wczytać tekstu (' + error.message + '). Możesz pobrać plik.');
      }
      return;
    }
    if (kind === 'pdf') {
      note('PDF · przewijaj strony dokumentu');
      const frame = document.createElement('iframe');
      frame.title = 'Podgląd PDF: ' + name;
      frame.className = 'cloud-pdf-frame';
      frame.referrerPolicy = 'no-referrer';
      frame.src = src + '#toolbar=1&navpanes=0';
      media.replaceChildren(frame);
      return;
    }
    if (kind === 'image') {
      const img = document.createElement('img');
      img.className = 'cloud-view-image';
      img.alt = name;
      img.src = src;
      img.addEventListener('error', () => message('Nie udało się otworzyć obrazu. Możesz pobrać plik.'));
      media.replaceChildren(img);
      return;
    }
    const element = document.createElement(kind === 'audio' ? 'audio' : 'video');
    element.className = kind === 'audio' ? 'cloud-audio-player' : 'cloud-video-player';
    element.controls = true;
    element.preload = 'metadata';
    if (kind === 'video') element.playsInline = true;
    element.src = src;
    element.addEventListener('error', () => {
      note('Nie udało się odtworzyć. Sprawdź zgodność kodeka i limity hostingu.');
    });
    note(kind === 'audio' ? 'MP3 · odtwarzacz audio' : 'MP4 · odtwarzacz wideo z przewijaniem');
    media.replaceChildren(element);
    // Kliknięcie oka jest interakcją użytkownika: można spróbować uruchomić materiał.
    element.play().catch(() => {
      note('Naciśnij ▶ w odtwarzaczu, aby rozpocząć odtwarzanie.');
    });
  }

  document.addEventListener('click', event => {
    const button = event.target.closest('button.cloud-preview');
    if (button) { event.preventDefault(); void openPreview(button); }
  });

  /** Klatki MP4 powstają lokalnie w przeglądarce (hosting nie potrzebuje ffmpeg/exec). */
  function loadVideoThumb(slot) {
    const src = slot.dataset.videoSrc;
    if (!src) return;
    const video = document.createElement('video');
    video.muted = true;
    video.defaultMuted = true;
    video.playsInline = true;
    video.preload = 'metadata';
    let ready = false;
    const cleanup = () => {
      video.pause();
      video.removeAttribute('src');
      video.load();
    };
    const capture = () => {
      if (ready || video.videoWidth < 1 || video.videoHeight < 1) return;
      try {
        const canvas = document.createElement('canvas');
        const ratio = Math.min(240 / video.videoWidth, 160 / video.videoHeight, 1);
        canvas.width = Math.max(1, Math.round(video.videoWidth * ratio));
        canvas.height = Math.max(1, Math.round(video.videoHeight * ratio));
        const ctx = canvas.getContext('2d');
        if (!ctx) return;
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        const img = document.createElement('img');
        img.className = 'cloud-thumb cloud-video-frame';
        img.alt = 'Miniatura filmu';
        img.src = canvas.toDataURL('image/jpeg', 0.72);
        const playBadge = document.createElement('span');
        playBadge.className = 'cloud-video-play';
        playBadge.textContent = '▶';
        slot.replaceChildren(img, playBadge);
        ready = true;
        cleanup();
      } catch { /* Zostaw ikonę MP4, gdy format/serwer blokuje klatkę. */ }
    };
    video.addEventListener('loadedmetadata', () => {
      const at = Number.isFinite(video.duration) && video.duration > 0.2
        ? Math.min(1.0, video.duration / 3) : 0;
      if (at > 0) {
        try { video.currentTime = at; } catch { /* fallback poniżej */ }
      }
    }, {once:true});
    video.addEventListener('seeked', capture);
    video.addEventListener('loadeddata', capture);
    video.addEventListener('error', cleanup, {once:true});
    video.src = src;
    video.load();
  }

  const thumbnails = document.querySelectorAll('.cloud-video-thumb[data-video-src]');
  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver(entries => {
      for (const entry of entries) if (entry.isIntersecting) {
        observer.unobserve(entry.target);
        loadVideoThumb(entry.target);
      }
    }, {rootMargin:'120px'});
    thumbnails.forEach(slot => observer.observe(slot));
  } else thumbnails.forEach(loadVideoThumb);
  document.querySelectorAll('.cloud-video-thumb').forEach(slot => {
    slot.addEventListener('click', () => slot.closest('.cloud-item')?.querySelector('button.cloud-preview')?.click());
    slot.tabIndex = 0;
    slot.setAttribute('role', 'button');
    slot.setAttribute('aria-label', 'Otwórz podgląd wideo');
    slot.addEventListener('keydown', event => {if (event.key === 'Enter' || event.key === ' ') {event.preventDefault();slot.click();}});
  });
})();
