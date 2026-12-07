<?php
declare(strict_types=1);
/** Wspólny szablon Z2: Bootstrap 5.3, rozwijane menu i ukrywanie po wylogowaniu. */
require_once __DIR__ . '/../_app/bootstrap.php';
function z2_start(string $title): void {
    log_visit();
    $logged = user() !== null;
    echo '<!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>'.e($title).' – Patryk Wajer</title>';
    echo '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">';
    echo '<link rel="stylesheet" href="'.e(url('z2/z2.css')).'"></head><body class="z2-body">';
    echo '<nav class="navbar navbar-expand-lg navbar-dark bg-primary z2-navbar" aria-label="Menu zadania 2"><div class="container-fluid">';
    echo '<a class="navbar-brand z2-brand" href="'.e(url('z2/index.php')).'">Strona główna</a>';
    echo '<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#z2Nav" aria-controls="z2Nav" aria-expanded="false" aria-label="Rozwiń menu"><span class="navbar-toggler-icon"></span></button>';
    echo '<div class="collapse navbar-collapse" id="z2Nav"><ul class="navbar-nav me-auto mb-0">';
    if ($logged) {
        foreach (['1'=>['1','2'],'2'=>['1','2'],'3'=>['1','2','3']] as $group=>$entries) {
           echo '<li class="nav-item dropdown"><a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Polecenia '.e($group).'.x</a><ul class="dropdown-menu">';
           foreach($entries as $entry){
               $number=$group.'.'.$entry;
               $icon=($number==='1.1'?'ⓘ ':($number==='1.2'?'✜ ':''));
               echo '<li><a class="dropdown-item" href="'.e(url('z2/polecenie'.$group.'_'.$entry.'.php')).'">'.$icon.'Polecenie '.e($number).'</a></li>';
           }
           echo '</ul></li>';
        }
        echo '<li class="nav-item"><a class="nav-link" href="'.e(url('z2/logout.php')).'">Wylogowanie ⇥</a></li>';
    } else {
        echo '<li class="nav-item"><a class="nav-link" href="'.e(url('z2/login.php')).'">Logowanie</a></li>';
        echo '<li class="nav-item"><a class="nav-link" href="'.e(url('z2/register.php')).'">Rejestracja</a></li>';
    }
    echo '</ul></div></div></nav><main class="z2-content">';
}
function z2_end(): void {
    echo '</main><footer class="z2-footer">Patryk Wajer</footer>';
    echo '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';
    pw_guest_client_script();
    echo '</body></html>';
}
function z2_command(string $group,string $number): void {
    must_login('z2/login.php');
    $label='Polecenie '.$group.'.'.$number;
    z2_start($label);
    echo '<p>'.e($label).'</p>';
    z2_end();
}
