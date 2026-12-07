<?php
/** Test fsockopen zgodnie z instrukcją laboratorium Z4. */
require __DIR__.'/../_app/bootstrap.php';must_login('z4/login.php');
page_start('Z4 – test fsockopen','z4');
echo '<h1>Test połączenia fsockopen()</h1><p>Próba połączenia z example.com na porcie 80 (wyłącznie test demonstracyjny).</p>';
if(!function_exists('fsockopen'))echo '<div class="alert err">fsockopen jest zablokowany przez hosting.</div>';
else {
    try{
        $errno=0;$errstr='';$sock=@fsockopen('example.com',80,$errno,$errstr,2);
        if(is_resource($sock)){fclose($sock);echo '<div class="alert ok">Połączenie TCP z example.com:80 udało się.</div>';}
        else echo '<div class="alert err">Nie udało się połączyć. '.e($errstr).' (kod: '.e($errno).'). Hosting może blokować połączenia wychodzące.</div>';
    }catch(Throwable $e){echo '<div class="alert err">Hosting nie obsługuje tego testu.</div>';}
}
echo '<p><a href="'.e(url('z4/index.php')).'">← Panel Z4</a></p>';page_end('z4');
