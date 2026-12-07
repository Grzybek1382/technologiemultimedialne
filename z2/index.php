<?php
require __DIR__.'/_layout.php';
z2_start('Zadanie 2 – Patryk Wajer');
if (user()) {
    echo '<p>Strona główna zadania 2. Wybierz polecenie z niebieskiego menu.</p>';
} else {
    echo '<p>Aby zobaczyć polecenia 1.x, 2.x i 3.x, <a href="'.e(url('z2/login.php')).'">zaloguj się</a> lub <a href="'.e(url('z2/register.php')).'">zarejestruj</a>.</p>';
}
z2_end();
