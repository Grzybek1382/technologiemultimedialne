<?php
require __DIR__.'/_common.php';z3_begin('whoami',true,true);
z3_test_title('3. whoami','Nazwa użytkownika systemowego, pod którym działa PHP.');
z3_lines(z3_command('whoami'));
z3_end();
