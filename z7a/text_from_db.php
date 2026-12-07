<?php
require __DIR__.'/sse.php';
sse_stream(function () {
    $row = db()->query('SELECT * FROM ajax_from_db ORDER BY id DESC LIMIT 1')->fetch();
    return $row ? ['id'=>$row['id'], 'data'=>$row['text1']] : null;
});
