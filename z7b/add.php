<?php
require __DIR__.'/db.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: formularz.php'); exit; }
$values = [];
for ($i=1;$i<=5;$i++) {
    $raw = $_POST['x'.$i] ?? '';
    if (!is_string($raw) || !is_numeric($raw) || !is_finite((float)$raw) || abs((float)$raw)>3.4e38) { http_response_code(400); exit('Wpisz pięć poprawnych liczb w zakresie FLOAT.'); }
    $values[] = (float)$raw;
}
try {
    db()->prepare('INSERT INTO pomiary (x1,x2,x3,x4,x5) VALUES (?,?,?,?,?)')->execute($values);
    header('Location: '.(($_POST['scada'] ?? '')==='1'?'formularz_scada.php':'formularz.php').'?ok=1');
} catch(Throwable $e) { db_error(); }
