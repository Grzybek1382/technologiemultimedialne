<?php
require __DIR__.'/db.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: formularz.php'); exit; }
$t = $_POST['text1'] ?? '';
if (!is_string($t) || trim($t)==='' || !preg_match('/^.{1,255}$/us', $t)) { http_response_code(400); exit('Wpisz tekst o długości 1–255 znaków.'); }
try { db()->prepare('INSERT INTO ajax_from_db (text1) VALUES (?)')->execute([$t]); header('Location: formularz.php?ok=1'); }
catch (Throwable $e) { db_error(); }
