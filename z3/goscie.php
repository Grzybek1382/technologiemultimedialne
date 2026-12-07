<?php
require __DIR__.'/_common.php';
// AJAX nie zapisuje nowej wizyty – odświeżanie nie fałszuje statystyk.
if (isset($_GET['partial'])) {
    must_login('z3/login.php');
    z3_guest_table('z3');
    exit;
}
z3_begin('Goście portalu',true);
z3_test_title('9. Goście portalu – rejestr wizyt','Rejestr IP, dat, przeglądarek i systemów operacyjnych. Sortowanie strzałkami i odświeżanie bez przeładowania strony.');
echo '<div id="z3GuestContent">';z3_guest_table('z3');echo '</div>';
echo '<script defer src="'.e(url('z3/reload.js')).'"></script>';
z3_end();
