<?php
require __DIR__.'/_common.php';z3_begin('top',true,true);
z3_test_title('4. top','Obciążenie systemu i lista procesów – jeżeli hosting udostępnia polecenie.');
z3_lines(z3_command('top -b -n 1'));
z3_end();
