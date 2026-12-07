<?php
function measurement_payload($row, $format) {
    $v = [];
    for ($i=1; $i<=5; $i++) $v['x'.$i] = (float)$row['x'.$i];
    switch ($format) {
        case 'csv': return implode("\t", array_values($v));
        case 'json': return json_encode($v, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        case 'xml':
            $xml = '<pomiary>';
            foreach ($v as $k => $n) $xml .= '<'.$k.'>'.htmlspecialchars((string)$n, ENT_XML1, 'UTF-8').'</'.$k.'>';
            return $xml.'</pomiary>';
        default: throw new InvalidArgumentException('Format');
    }
}
function measurement_event($format) {
    $row = db()->query('SELECT * FROM pomiary ORDER BY id DESC LIMIT 1')->fetch();
    return $row ? ['id'=>$row['id'], 'data'=>measurement_payload($row, $format)] : null;
}
