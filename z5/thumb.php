<?php
declare(strict_types=1);
/** Miniatury obrazów w MyCloud. Brak GD = oryginalny obraz pomniejszony w CSS. */
require __DIR__ . '/../_app/cloud.php';
must_login('z5/login.php');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range'=>1]]);
if (!$id) { http_response_code(400); exit; }
$file = run('SELECT * FROM cloud_files WHERE id=?', [$id])->fetch();
if (!$file || !cloud_can_read($file)) { http_response_code(403); exit; }
if (cloud_preview_type($file) !== 'image') { http_response_code(415); exit; }
$path = cloud_file_path($file);
if (!is_file($path) || !is_readable($path)) { http_response_code(404); exit; }
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
if (!in_array($mime, ['image/jpeg','image/png','image/webp','image/gif'], true)) { http_response_code(415); exit; }
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');

// Ograniczenie liczby pikseli chroni mały hosting przed kosztownym dekodowaniem.
$dims = @getimagesize($path);
if ($dims && $dims[0] > 0 && $dims[1] > 0 && ($dims[0] * $dims[1]) <= 12000000 && function_exists('imagecreatefromstring') && function_exists('imagecreatetruecolor') && function_exists('imagejpeg')) {
    $bytes = @file_get_contents($path);
    $src = $bytes === false ? false : @imagecreatefromstring($bytes);
    if ($src !== false) {
        $maxW=240; $maxH=160;
        $ratio=min(1.0, min($maxW/$dims[0],$maxH/$dims[1]));
        $w=max(1,(int)round($dims[0]*$ratio));
        $h=max(1,(int)round($dims[1]*$ratio));
        $out=imagecreatetruecolor($w,$h);
        $white=imagecolorallocate($out,255,255,255);
        imagefill($out,0,0,$white);
        imagecopyresampled($out,$src,0,0,0,0,$w,$h,$dims[0],$dims[1]);
        header('Content-Type: image/jpeg');
        imagejpeg($out,null,77);
        imagedestroy($out);
        imagedestroy($src);
        exit;
    }
}
header('Content-Type: '.$mime);
header('Content-Length: '.filesize($path));
readfile($path);
