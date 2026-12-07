<?php
require __DIR__.'/_common.php';
z3_begin('Zadanie 3 – Geolokalizacja');
echo '<h1 class="fs-4 fw-bold mb-3">Zadanie 3 (z3) – Geolokalizacja, logowanie wizyt gości portalu</h1>';
echo '<p><a href="'.e(url('index.php')).'">← Powrót do listy zadań</a></p>';
if(!user()) echo '<div class="alert alert-info">Aby uruchomić skrypty i wyświetlić rejestr, <a href="'.e(url('z3/login.php')).'">zaloguj się</a> lub <a href="'.e(url('z3/register.php')).'">utwórz konto</a>. Wykorzystywane są sesje z Z1 i formularze z Z2.</div>';
echo '<ul class="z3-links">';
 $items=[
 ['index1.php','1. Netstat PHP – ograniczenie hostingu'],
 ['index2.php','2. phpinfo() – konfiguracja serwera PHP'],
 ['index3.php','3. whoami – użytkownik serwera'],
 ['index4.php','4. top – procesy serwera'],
 ['index5.php','5. ls -al – pliki i uprawnienia'],
 ['index6.php','6. DNS get record – domena pbs.edu.pl'],
 ['index7.php','7. gethostbyname, REMOTE_ADDR, gethostbyaddr'],
 ['index8.php','8. Geolokalizacja (ipinfo.io) oraz Google Maps'],
 ['index9.php','9. Goście portalu – rejestr wizyt i dane przeglądarki']];
 foreach($items as [$href,$title])echo '<li><a href="'.e(url('z3/'.$href)).'">'.e($title).'</a></li>';
echo '</ul><div class="alert alert-light border">Skrypty 1–5 mogą być blokowane przez hosting InfinityFree. Dla testów systemowych wymagane jest konto administratora. Rejestr wizyt jest współdzielony z późniejszymi zadaniami.</div>';
z3_end();
