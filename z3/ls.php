<?php
require __DIR__.'/_common.php';z3_begin('ls -al',true,true);
z3_test_title('5. ls -al','Lista plików i ich uprawnień w katalogu zadania Z3.');
z3_lines(z3_command('ls -al '.escapeshellarg(__DIR__)));
z3_end();
