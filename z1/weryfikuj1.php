<?php
// Cel ćwiczenia: pokazanie skutków SQL Injection. UWAGA: celowo podatny skrypt.
// Do testu używaj wyłącznie fikcyjnych kont user1 i user2.
require_once __DIR__.'/_common.php';
z1_header('Weryfikacja logowania 1');
if (($_SERVER['REQUEST_METHOD']??'GET')!=='POST') {echo '<p>Przejdź do <a href="index1.php">formularza logowania</a>.</p>';z1_footer();exit;}
$login=(string)($_POST['user']??'');
$haslo=(string)($_POST['pass']??'');
try {
    // Świadomie NIEBEZPIECZNY wzorzec (tylko laboratorium): sklejanie SQL z danymi z formularza.
    // Podzapytanie ogranicza normalnie zwracane dane do kont demonstracyjnych.
    $sql="SELECT username, `password` FROM (SELECT username, `password` FROM users WHERE username IN ('user1','user2')) AS testowi WHERE username='$login' AND `password`='$haslo' LIMIT 1";
    $r=db()->query($sql)->fetch();
    if($r){echo '<p><strong>Logowanie OK.</strong> User: '.z1h($r['username']).'.</p>';
        echo '<p>Wariant 1 nie chroni zapytania przed SQL Injection.</p>';
    }else{echo '<p>Błąd nazwy użytkownika lub hasła.</p>';}
} catch (PDOException $e) {echo '<p>Zapytanie testowe nie mogło zostać wykonane (możliwa niepoprawna składnia wpisanego SQL).</p>';}
echo '<p><a href="index1.php">Ponów próbę</a></p>';
z1_footer();
