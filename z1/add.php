<?php
require_once __DIR__.'/_common.php';
z1_header('Rejestracja użytkownika');
if (($_SERVER['REQUEST_METHOD']??'GET')!=='POST') {echo '<p><a href="rejestruj.php">Przejdź do rejestracji</a>.</p>';z1_footer();exit;}
$login=trim((string)($_POST['user']??''));
$pass=(string)($_POST['pass']??'');
$pass2=(string)($_POST['pass2']??'');
if ($login==='' || $pass==='') {echo '<p>Login i hasło nie mogą być puste.</p>';}
elseif(strlen($login)>80) {echo '<p>Login jest zbyt długi (limit tabeli users: 80 znaków).</p>';}
elseif ($pass!==$pass2) {echo '<p>Podane hasła nie są identyczne.</p>';}
else {
    try {
        // Zgodnie z przyjętą dla tego projektu strukturą: users.password (bez hashowania).
        $stmt=db()->prepare('INSERT INTO users(username, `password`, role) VALUES (?, ?, ?)');
        $stmt->execute([$login,$pass,'user']);
        echo '<p><strong>Rejestracja zakończona pomyślnie.</strong> Nowy login: '.z1h($login).'.</p>';
        echo '<p><a href="index3.php">Zaloguj się</a></p>';
    } catch (PDOException $e) {
        if($e->getCode()==='23000') echo '<p>Taki login jest już zajęty.</p>';
        else echo '<p>Błąd bazy danych podczas rejestracji. Sprawdź strukturę users.</p>';
    }
}
echo '<p><a href="rejestruj.php">Powrót do rejestracji</a></p>';
z1_footer();
