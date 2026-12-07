<?php
// Uwierzytelnienie i rozpoczęcie sesji dla podpunktu 3.
require_once __DIR__.'/_common.php';
if (($_SERVER['REQUEST_METHOD']??'GET')!=='POST') {header('Location: index3.php');exit;}
$login=(string)($_POST['user']??'');
$haslo=(string)($_POST['pass']??'');
try {
    $statement=db()->prepare('SELECT id,username,`password` FROM users WHERE username = ? LIMIT 1');
    $statement->execute([$login]);
    $r=$statement->fetch();
    if($r && (string)$r['password']===$haslo){
        session_regenerate_id(true);
        $_SESSION['loggedin']=true;
        $_SESSION['z1_username']=(string)$r['username'];
        header('Location: index4.php');exit;
    }
} catch (PDOException $e) {z1_header('Błąd bazy');z1_db_error();z1_footer();exit;}
z1_header('Błąd logowania');
echo '<p>Nieprawidłowa nazwa użytkownika lub hasło.</p><a href="index3.php">Spróbuj ponownie</a>';
z1_footer();
