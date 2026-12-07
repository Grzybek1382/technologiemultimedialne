<?php
require __DIR__.'/_common.php';z3_begin('dns_get_record',true);
z3_test_title('6. DNS get record','Rekordy DNS domeny pbs.edu.pl');
try{$records=@dns_get_record('pbs.edu.pl',DNS_A|DNS_AAAA|DNS_MX|DNS_NS);z3_lines($records?[print_r($records,true)]:['Brak rekordów – serwer mógł zablokować zapytania DNS.']);}
catch(Throwable $e){z3_lines(['Funkcja DNS jest niedostępna na hostingu.']);}
z3_end();
