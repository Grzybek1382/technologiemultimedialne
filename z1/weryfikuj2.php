<?php
// Bezpieczniejszy przykład: wyszukanie użytkownika przez przygotowane zapytanie,
// potem porównanie hasła w PHP, a nie przez sklejanie SQL.
require_once __DIR__.'/_common.php';
z1_header('Weryfikacja logowania 2');
if (($_SERVER['REQUEST_METHOD']??'GET')!=='POST') {echo '<p>Przejdź do <a href="index2.php">formularza logowania</a>.</p>';z1_footer();exit;}
$login=(string)($_POST['user']??'');
$haslo=(string)($_POST['pass']??'');
try {
    $statement=db()->prepare('SELECT username, `password` FROM users WHERE username = ? LIMIT 1');
    $statement->execute([$login]);
    $r=$statement->fetch();
    if(!$r){echo '<p>Brak użytkownika o takim loginie.</p>';}
    elseif((string)$r['password']===$haslo){echo '<p><strong>Logowanie OK.</strong> User: '.z1h($r['username']).'.</p>';}
    else{echo '<p>Błąd w haśle.</p>';}
} catch (PDOException $e) { z1_db_error(); }
echo '<p><a href="index2.php">Ponów próbę</a></p>';
z1_footer();
