<?php
require __DIR__.'/../z3/_common.php';
must_login('z4/login.php');
page_start('Goście portalu – z4','z4',true);
echo '<h1>Goście portalu – rejestr wizyt (templatka z3)</h1>';
echo '<p><a href="'.e(url('z4/index.php')).'">← Panel z4</a> | <a href="'.e(url('z4/monitor.php')).'">Lista monitorowanych usług</a></p>';
z3_guest_table('z4');
page_end('z4');
