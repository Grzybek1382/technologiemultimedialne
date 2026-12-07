<?php
require __DIR__.'/../_app/netflix.php';
if(user())nf_log('wylogowanie');
unset($_SESSION['uid']);session_regenerate_id(true);jump('z7/login.php');
