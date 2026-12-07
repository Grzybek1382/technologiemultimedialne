<?php
require __DIR__.'/../_app/bootstrap.php';
if(user())log_visit('wylogowanie',user()['username']);
$_SESSION=[];session_regenerate_id(true);jump('index.php');
