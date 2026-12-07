<?php
declare(strict_types=1);
require __DIR__ . '/_common.php';

// Na tym hostingu exec() jest zablokowane; nie wyświetlamy pustej tabeli
// ani nie próbujemy pobierać listy aktywnych połączeń.
z3_begin('Netstat PHP', true, true);
z3_test_title('1. Netstat PHP', 'Sprawdzenie dostępności narzędzia na serwerze.');
echo '<div class="alert alert-info" role="status">'
   . 'Polecenie <code>netstat</code> nie jest dostępne na tym hostingu, '
   . 'ponieważ wykonywanie poleceń systemowych jest zablokowane. '
   . 'Pusta lista połączeń nie jest wyświetlana.'
   . '</div>';
z3_end();
