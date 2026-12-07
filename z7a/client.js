function connectSSE(url, render, clear) {
    const state = document.getElementById('state');
    const last = document.getElementById('last');
    let source = null;
    function status(text, cls) { state.textContent = text; state.className = 'state ' + cls; }
    function start() {
        if (source) source.close();
        if (!window.EventSource) { status('Przeglądarka nie obsługuje EventSource.', 'bad'); return; }
        status('Łączenie…', '');
        source = new EventSource(url);
        source.onopen = () => status('Połączono (SSE). Oczekiwanie na dane…', 'ok');
        source.onmessage = e => {
            try {
                render(e.data);
                last.textContent = new Date().toLocaleTimeString('pl-PL') + ' | ID: ' + e.lastEventId;
                status('Odebrano dane (SSE).', 'ok');
            } catch (err) { status('Błąd formatu: ' + err.message, 'bad'); }
        };
        source.addEventListener('empty', () => { if(clear) clear(); status('Brak rekordów – dodaj dane w formularzu.', ''); });
        source.addEventListener('db_error', e => { status(e.data, 'bad'); source.close(); });
        source.onerror = () => status('Przerwa strumienia – EventSource ponawia połączenie…', '');
    }
    document.getElementById('start').onclick = start;
    document.getElementById('stop').onclick = () => { if(source) source.close(); status('Połączenie zatrzymane.', ''); };
    window.addEventListener('pagehide', () => { if(source) source.close(); });
    start();
}
