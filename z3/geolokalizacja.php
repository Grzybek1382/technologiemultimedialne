<?php
require __DIR__.'/_common.php';z3_begin('Geolokalizacja',true);
z3_test_title('8. Geolokalizacja (ipinfo.io)','Lokalizacja jest przybliżona i zależy od operatora, VPN oraz dostępności zewnętrznego API.');
$ip=ip_addr();$geo=z3_geo($ip);
echo '<p>Twój publiczny adres IP widziany przez serwer: <b>'.e($ip).'</b></p>';
echo '<table class="table table-striped table-bordered" style="max-width:750px"><tbody>';
foreach(['ip'=>'IP','country'=>'Kraj','region'=>'Region','city'=>'Miasto','loc'=>'Współrzędne','org'=>'Operator sieci'] as $key=>$label)
 echo '<tr><th>'.e($label).'</th><td>'.e($geo[$key]??'Brak danych').'</td></tr>';
echo '</tbody></table>';
$url=z3_map_url((string)($geo['loc']??''));
if($url)echo '<p><a href="'.e($url).'" target="_blank" rel="noopener">Zobacz lokalizację w Google Maps</a></p>';
else echo '<div class="alert alert-warning">Nie udało się pobrać współrzędnych. Na darmowych hostingach zapytania do ipinfo.io bywają blokowane. <a href="https://ipinfo.io/'.e(rawurlencode($ip)).'" target="_blank" rel="noopener">Zobacz IP w ipinfo.io</a>.</div>';
z3_end();
