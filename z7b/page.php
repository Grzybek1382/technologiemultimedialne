<?php
require_once __DIR__ . '/db.php';
function page_start($title) {
    no_cache();
    echo '<!doctype html><html lang="pl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate"><meta http-equiv="Pragma" content="no-cache"><meta http-equiv="Expires" content="0"><title>'.h($title).'</title><link rel="stylesheet" href="style.css"></head><body><main><h1>'.h($title).'</h1><p><a href="index.php">← Menu zadania</a> | <a href="../">Lista zadań</a></p>';
}
function page_end() { echo '<footer>Patryk Wajer • Technologie Multimedialne</footer></main></body></html>'; }
