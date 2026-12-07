<?php
declare(strict_types=1);
/**
 * Bezpieczny podgląd plików MyCloud (tylko własne lub udostępnione).
 * PDF/obrazy/tekst dostarczamy inline, MP3 i MP4 obsługują Range (206).
 * Pliki ZIP, PHP, HTML i inne nieobsługiwane formaty nie mają podglądu.
 */
require __DIR__ . '/../_app/cloud.php';
must_login('z5/login.php');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) { http_response_code(400); exit('Nieprawidłowe ID.'); }
$file = run('SELECT * FROM cloud_files WHERE id=?', [$id])->fetch();
if (!$file || !cloud_can_read($file)) { http_response_code(403); exit('Brak dostępu do tego pliku.'); }
$path = cloud_file_path($file);
if (!is_file($path) || !is_readable($path)) { http_response_code(404); exit('Nie znaleziono pliku.'); }
$kind = cloud_preview_type($file);
if ($kind === '') { http_response_code(415); exit('Tego typu pliku nie można podglądać. Użyj Pobierz.'); }

$realMime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
$mime = null;
if ($kind === 'image' && in_array($realMime, ['image/png','image/jpeg','image/webp','image/gif'], true)) {
    $mime = $realMime;
} elseif ($kind === 'pdf') {
    $head = file_get_contents($path, false, null, 0, 8);
    if (str_starts_with((string)$head, '%PDF-')) $mime = 'application/pdf';
} elseif ($kind === 'text') {
    // Tekst jest bezpiecznie renderowany przez JS jako textContent, bez wykonywania HTML.
    $mime = 'text/plain; charset=utf-8';
} elseif ($kind === 'audio') {
    $head = file_get_contents($path, false, null, 0, 4);
    $isMpeg = in_array($realMime, ['audio/mpeg','audio/mp3','audio/x-mpeg','audio/x-mp3'], true);
    $isId3 = strncmp((string)$head, 'ID3', 3) === 0;
    $isFrame = strlen((string)$head) >= 2 && ord($head[0]) === 0xff && (ord($head[1]) & 0xe0) === 0xe0;
    if ($isMpeg || $isId3 || $isFrame) $mime = 'audio/mpeg';
} elseif ($kind === 'video') {
    $head = file_get_contents($path, false, null, 0, 12);
    $isMp4 = strlen((string)$head) >= 8 && substr($head, 4, 4) === 'ftyp';
    if ($isMp4 || in_array($realMime, ['video/mp4','application/mp4'], true)) $mime = 'video/mp4';
}
if ($mime === null) { http_response_code(415); exit('Plik nie ma poprawnego formatu do podglądu.'); }

$size = filesize($path);
if ($size === false) { http_response_code(500); exit('Nie można odczytać rozmiaru pliku.'); }
$start = 0;
$end = $size - 1;
$partial = false;

// Obsługa nagłówka Range niezbędna do seek, audio/video i pobierania klatek MP4.
if ($size > 0 && isset($_SERVER['HTTP_RANGE'])) {
    $range = trim((string)$_SERVER['HTTP_RANGE']);
    if (!preg_match('/^bytes=(\d*)-(\d*)$/', $range, $m) || ($m[1] === '' && $m[2] === '')) {
        header('Content-Range: bytes */' . $size);
        http_response_code(416);
        exit;
    }
    if ($m[1] === '') {
        $suffix = (int)$m[2];
        if ($suffix < 1) { header('Content-Range: bytes */'.$size); http_response_code(416); exit; }
        $start = max(0, $size - $suffix);
    } else {
        $start = (int)$m[1];
        if ($m[2] !== '') $end = min($end, (int)$m[2]);
    }
    if ($start >= $size || $start > $end) {
        header('Content-Range: bytes */' . $size);
        http_response_code(416);
        exit;
    }
    $partial = true;
}

header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="podglad"; filename*=UTF-8\'\'' . rawurlencode((string)$file['name']));
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Cache-Control: private, no-store, max-age=0');
header('Referrer-Policy: no-referrer');
header('Accept-Ranges: bytes');
if ($partial) {
    http_response_code(206);
    header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
}
header('Content-Length: ' . max(0, $end - $start + 1));
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'HEAD' || $size === 0) exit;

// Strumieniujemy w porcjach, żeby nie wczytywać całego pliku MP4 do pamięci PHP.
$handle = fopen($path, 'rb');
if ($handle === false) exit;
fseek($handle, $start);
$left = $end - $start + 1;
while ($left > 0 && !feof($handle) && connection_status() === CONNECTION_NORMAL) {
    $data = fread($handle, min(131072, $left));
    if ($data === false || $data === '') break;
    echo $data;
    $left -= strlen($data);
    if (function_exists('flush')) flush();
}
fclose($handle);
