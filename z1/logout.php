<?php
require_once __DIR__.'/_common.php';
// Wylogowanie z ćwiczenia z1; pozostałe moduły mają własne dane sesji.
unset($_SESSION['loggedin'], $_SESSION['z1_username']);
header('Location: index3.php');exit;
