<?php
require_once __DIR__ . '/db.php';
function sse_stream($read) {
    no_cache();
    header('Content-Type: text/event-stream; charset=UTF-8');
    header('X-Accel-Buffering: no');
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    @ini_set('zlib.output_compression', '0');
    while (ob_get_level() > 0) { if (!@ob_end_flush()) break; }
    // Komentarz SSE pomaga opróżnić bufory; przeglądarka go ignoruje.
    echo "retry: 1000\n:" . str_repeat(' ', 4096) . "\n\n";
    flush();
    // Krótki strumień ogranicza zajęcie procesu PHP na hostingu współdzielonym.
    // EventSource sam ponawia połączenie po zakończeniu odpowiedzi.
    for ($i = 0; $i < 8 && !connection_aborted(); $i++) {
        try {
            $event = $read();
            if ($event === null) {
                echo "event: empty\ndata: Brak rekordów\n\n";
            } else {
                echo 'id: ' . (int)$event['id'] . "\n";
                $data = str_replace(["\r\n", "\r"], "\n", $event['data']);
                foreach (explode("\n", $data) as $line) echo 'data: ' . $line . "\n";
                echo "\n";
            }
        } catch (Throwable $e) {
            echo "event: db_error\ndata: Sprawdź konfigurację MySQL i import SQL.\n\n";
            flush();
            return;
        }
        flush();
        if ($i < 7) sleep(1);
    }
}
