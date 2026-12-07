<?php
require __DIR__.'/_common.php';
// Raport phpinfo jest dostępny wyłącznie administratorowi: ujawnia szczegóły środowiska PHP.
if(!user())jump('z3/login.php');
if(!admin()){http_response_code(403);exit('Ten test jest dostępny wyłącznie administratorowi.');}
log_visit();
echo '<!doctype html><html lang="pl"><head><meta charset="utf-8"><title>PHP info – Wajer</title></head><body><p><a href="'.e(url('z3/index.php')).'">← Z3</a></p>';
phpinfo(INFO_GENERAL|INFO_CONFIGURATION|INFO_MODULES);
pw_guest_client_script();
echo '</body></html>';
