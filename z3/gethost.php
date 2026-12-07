<?php
require __DIR__.'/_common.php';z3_begin('Funkcje DNS i REMOTE_ADDR',true);
z3_test_title('7. gethostbyname(), gethostbyaddr(), REMOTE_ADDR');
$ip=ip_addr();
function z3_reverse(string $s): string {try{return @gethostbyaddr($s)?:'Brak';}catch(Throwable $e){return 'Brak';}}
try{$dns=@gethostbyname('pbs.edu.pl');}catch(Throwable $e){$dns='Brak';}
echo '<table class="table table-striped table-bordered" style="max-width:850px"><tbody>';
foreach([['gethostbyname(pbs.edu.pl)',$dns],['REMOTE_ADDR – adres gościa',$ip],['gethostbyaddr(8.8.8.8)',z3_reverse('8.8.8.8')],['gethostbyaddr(REMOTE_ADDR)',z3_reverse($ip)]] as [$name,$value])
    echo '<tr><th>'.e($name).'</th><td>'.e($value).'</td></tr>';
echo '</tbody></table>';
z3_end();
