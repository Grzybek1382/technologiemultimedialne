<?php
declare(strict_types=1);
/**
 * Zadanie 3: rozszerzenie szablonu Z2 o testy PHP i geolokalizację.
 * Reużywamy logowania, rejestracji, sesji i bazy z wcześniejszych ćwiczeń.
 * Całość opiera się na Bootstrap 5.3 i wspólnym module _app/bootstrap.php.
 */
require_once __DIR__ . '/../_app/bootstrap.php';
function z3_begin(string $title, bool $mustBeLogged=false, bool $mustBeAdmin=false): void {
    if ($mustBeAdmin) {must_login('z3/login.php'); if(!admin()){http_response_code(403);exit('Zadanie diagnostyczne dostępne wyłącznie administratorowi.');}}
    elseif ($mustBeLogged) must_login('z3/login.php');
    log_visit();
    $u=user();
    echo '<!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>'.e($title).' – Wajer</title>';
    echo '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">';
    echo '<link rel="stylesheet" href="'.e(url('z3/z3.css')).'">';
    echo '</head><body><nav class="navbar navbar-expand-lg navbar-dark bg-primary py-1"><div class="container-fluid">';
    echo '<a class="navbar-brand small" href="'.e(url('z3/index.php')).'">Zadanie 3</a>';
    echo '<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#z3Nav" aria-controls="z3Nav" aria-expanded="false" aria-label="Rozwiń menu"><span class="navbar-toggler-icon"></span></button>';
    echo '<div class="collapse navbar-collapse" id="z3Nav"><ul class="navbar-nav me-auto">';
    echo '<li class="nav-item"><a class="nav-link" href="'.e(url('index.php')).'">Strona główna</a></li>';
    if ($u) {
       foreach (['Testy serwera'=>[['index1.php','netstat'],['index2.php','phpinfo()'],['index3.php','whoami'],['index4.php','top'],['index5.php','ls -al']],
           'DNS i geolokalizacja'=>[['index6.php','dns_get_record'],['index7.php','gethostbyname / gethostbyaddr'],['index8.php','Geolokalizacja IP']],
           'Rejestr wizyt'=>[['index9.php','Goście portalu'],['goscie.php?mode=group','Unikalne adresy IP'],['goscie.php?mode=group_count','Ranking odwiedzin']]] as $name=>$links) {
            echo '<li class="nav-item dropdown"><a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">'.e($name).'</a><ul class="dropdown-menu">';
            foreach($links as [$href,$label]) echo '<li><a class="dropdown-item" href="'.e(url('z3/'.$href)).'">'.e($label).'</a></li>';
            echo '</ul></li>';
       }
       echo '<li class="nav-item"><a class="nav-link" href="'.e(url('z3/logout.php')).'">Wylogowanie ⇥</a></li>';
    } else {
       echo '<li class="nav-item"><a class="nav-link" href="'.e(url('z3/login.php')).'">Logowanie</a></li>';
       echo '<li class="nav-item"><a class="nav-link" href="'.e(url('z3/register.php')).'">Rejestracja</a></li>';
    }
    echo '</ul>'.($u?'<span class="navbar-text text-white-50 small">Zalogowany: '.e($u['username']).'</span>':'').'</div></div></nav>';
    echo '<main class="container-fluid py-3">';
}
function z3_end(): void {
    echo '</main><footer class="z3-footer">Patryk Wajer · Zadanie 3 (z3) · Geolokalizacja i rejestr wizyt</footer>';
    echo '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';
    pw_guest_client_script();
    echo '</body></html>';
}
function z3_back(): void { echo '<p><a href="'.e(url('z3/index.php')).'">← Lista testów Z3</a></p>'; }
function z3_test_title(string $name, string $description=''): void {
    echo '<h1 class="fs-4">'.e($name).'</h1>';
    if($description!=='')echo '<p class="text-secondary">'.e($description).'</p>';
    z3_back();
}
function z3_command(string $command): array {
    // WYŁĄCZNIE wbudowane testy z instrukcji, bez danych wejściowych od użytkowników.
    if(!function_exists('exec') || stripos(','.ini_get('disable_functions').',',',exec,')!==false) return ['Polecenie exec() jest zablokowane na hostingu.'];
    try {
        $output=[]; $code=1;
        @exec($command.' 2>&1',$output,$code);
        if(!$output) return ['Brak wyniku. Hosting mógł zablokować wykonywanie poleceń systemowych.'];
        return array_slice($output,0,65);
    } catch(Throwable $e){ return ['Polecenie nie jest dostępne w tym planie hostingu.']; }
}
function z3_lines(array $lines): void {echo '<pre class="command-output">'.e(implode("\n",$lines)).'</pre>';}
function z3_geo(string $ip): array {
    // IP pobieramy z REMOTE_ADDR lub z własnego rejestru, nie od użytkownika.
    if(!filter_var($ip,FILTER_VALIDATE_IP)) return [];
    if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE)) return [];
    static $memory=[];
    if(isset($memory[$ip]))return $memory[$ip];
    $cache=dirname(__DIR__).'/storage/geocache';
    if(!is_dir($cache))@mkdir($cache,0750,true);
    $file=$cache.'/'.hash('sha256',$ip).'.json';
    if(is_file($file) && time()-filemtime($file)<86400){
        $data=json_decode((string)@file_get_contents($file),true);
        if(is_array($data))return $memory[$ip]=$data;
    }
    $url='https://ipinfo.io/'.rawurlencode($ip).'/json';
    $raw=false;
    try {
        if(function_exists('curl_init')){
            $ch=curl_init($url);
            curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT_MS=>550,CURLOPT_TIMEOUT_MS=>1100,CURLOPT_FOLLOWLOCATION=>false]);
            $raw=@curl_exec($ch); curl_close($ch);
        } elseif(ini_get('allow_url_fopen')){
            $ctx=stream_context_create(['http'=>['timeout'=>1,'ignore_errors'=>false]]);
            $raw=@file_get_contents($url,false,$ctx);
        }
    } catch(Throwable $e){/* Usługi geolokalizacji mogą być zablokowane. */}
    $geo=is_string($raw)?json_decode($raw,true):null;
    if(!is_array($geo)||isset($geo['bogon'])||isset($geo['error'])) $geo=[];
    $out=[];
    foreach(['ip','city','region','country','loc','org'] as $key) if(isset($geo[$key])&&is_string($geo[$key]))$out[$key]=substr($geo[$key],0,120);
    if(is_dir($cache)&&is_writable($cache))@file_put_contents($file,json_encode($out));
    return $memory[$ip]=$out;
}
function z3_map_url(string $loc): string {
    if(!preg_match('/^-?\d+(?:\.\d+)?,-?\d+(?:\.\d+)?$/',$loc)) return '';
    [$lat,$lon]=array_map('floatval',explode(',',$loc,2));
    if(abs($lat)>90||abs($lon)>180)return '';
    return 'https://www.google.com/maps?q='.rawurlencode($loc);
}
/** Rozpoznaj system na podstawie User-Agent. Nie jest to pewna identyfikacja urządzenia. */
function z3_system(string $ua): string {
    if (stripos($ua,'Android')!==false) return 'Android';
    if (preg_match('/iPhone|iPad|iPod/i',$ua))return 'iOS / iPadOS';
    if (stripos($ua,'Windows NT 10.0')!==false)return 'Windows 10/11';
    if (stripos($ua,'Windows')!==false)return 'Windows';
    if (stripos($ua,'Macintosh')!==false||stripos($ua,'Mac OS X')!==false)return 'macOS';
    if (stripos($ua,'Linux')!==false)return 'Linux';
    return $ua===''?'Nie podano':'Inny / nieznany';
}
function z3_guest_table(string $module='z3'): void {
    must_login($module.'/login.php');
    $mode=(string)($_GET['mode']??'all');
    if(!in_array($mode,['all','group','group_count'],true))$mode='all';
    $sort=(string)($_GET['sort']??'date');
    if(!in_array($sort,['date','ip','count'],true))$sort='date';
    $dir=strtolower((string)($_GET['dir']??'desc'))==='asc'?'asc':'desc';
    $page=max(1,min(10000,(int)($_GET['page']??1)));
    $limit=40;$offset=($page-1)*$limit;
    $base=url($module.'/goscie.php');
    $params=['mode'=>$mode,'sort'=>$sort,'dir'=>$dir,'page'=>$page];
    $link=function(array $changes=[])use($base,$params):string {return $base.'?'.http_build_query(array_merge($params,$changes));};
    echo '<div class="mb-3 d-flex align-items-center flex-wrap gap-2">';
    echo '<a href="'.e($link(['mode'=>'all','page'=>1])).'">Wszystkie wizyty</a> · ';
    echo '<a href="'.e($link(['mode'=>'group','page'=>1])).'">Unikalne IP</a> · ';
    echo '<a href="'.e($link(['mode'=>'group_count','page'=>1,'sort'=>'count'])).'">Ranking IP</a> · ';
    echo '<a class="btn btn-sm btn-outline-primary" href="'.e($link()).'" id="z3ManualRefresh">⟳ Odśwież</a>';
    echo '<span class="small text-muted" id="z3LastUpdated">Aktualizacja co 15 s</span></div>';
    try {
        $where=admin()?'':' WHERE user_id=?';$args=admin()?[]:[uid()];
        if($mode==='all'){
            $count=(int)run('SELECT COUNT(*) FROM goscieportalu'.$where,$args)->fetchColumn();
            $order=$sort==='ip'?'ipaddress':($sort==='count'?'id':'`datetime`');
            $query='SELECT * FROM goscieportalu'.$where.' ORDER BY '.$order.' '.$dir.',id DESC LIMIT '.$limit.' OFFSET '.$offset;
        }else{
            $count=(int)run('SELECT COUNT(DISTINCT ipaddress) FROM goscieportalu'.$where,$args)->fetchColumn();
            $order=$sort==='ip'?'ipaddress':($sort==='count'?'total':'`datetime`');
            $query='SELECT MAX(id) id,ipaddress,MAX(`datetime`) `datetime`,COUNT(*) total,MAX(user_agent) user_agent,MAX(browser) browser FROM goscieportalu'.$where.' GROUP BY ipaddress ORDER BY '.$order.' '.$dir.' LIMIT '.$limit.' OFFSET '.$offset;
        }
        $rows=run($query,$args)->fetchAll();
    } catch(Throwable $ex){echo '<div class="alert alert-warning">Nie można odczytać tabeli <code>goscieportalu</code> z bazy zadania '.$module.'. Sprawdź import SQL.</div>';return;}
    if(!$rows){echo '<div class="alert alert-info">Brak wizyt do wyświetlenia.</div>';return;}
    $sortHeader=function(string $label,string $key)use($link,$sort,$dir):string {
        $next=$sort===$key&&$dir==='asc'?'desc':'asc';
        $arrow=$sort===$key?($dir==='asc'?' ↑':' ↓'):' ↕';
        return '<a class="text-white text-decoration-none" href="'.e($link(['sort'=>$key,'dir'=>$next,'page'=>1])).'">'.e($label.$arrow).'</a>';
    };
    echo '<div class="table-responsive"><table class="table table-striped table-sm table-bordered table-hover table-visits"><thead class="table-dark"><tr>';
    echo '<th>ID</th><th>'.$sortHeader('IP','ip').'</th><th>'.$sortHeader('Data i godzina','date').'</th><th>Przeglądarka</th><th>System</th><th>Lokalizacja</th><th>Mapa</th>';
    if($mode==='all')echo '<th>Ekran</th><th>Okno</th><th>Kolory</th><th>Ciasteczka</th><th>Java</th><th>Język</th><th>Zdarzenie</th>';
    else echo '<th>'.$sortHeader('Liczba wizyt','count').'</th>';
    echo '</tr></thead><tbody>';
    $geos=[];$geoRequests=0;
    foreach($rows as $r){
        $ip=(string)$r['ipaddress'];
        if(!array_key_exists($ip,$geos)&&$geoRequests<5){$geos[$ip]=z3_geo($ip);$geoRequests++;}
        $geo=$geos[$ip]??[];
        $area=trim(implode(', ',array_filter([$geo['city']??'',$geo['region']??'',$geo['country']??''])));
        $map=z3_map_url((string)($geo['loc']??''));
        echo '<tr><td>'.e($r['id']).'</td><td>'.e($ip).'</td><td>'.e($r['datetime']).'</td><td>'.e($r['browser']??'—').'</td>';
        echo '<td>'.e(z3_system((string)($r['user_agent']??''))).'</td>';
        echo '<td>'.e($area?:'Brak danych').'</td><td>'.($map?'<a href="'.e($map).'" target="_blank" rel="noopener">Google Maps</a>':'—').'</td>';
        if($mode==='all')foreach(['screen_size','window_size','colors','cookies','java','lang','event'] as $col)echo '<td>'.e($r[$col]??'—').'</td>';
        else echo '<td>'.e($r['total']).'</td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';
    $pages=max(1,(int)ceil($count/$limit));
    echo '<nav class="d-flex gap-3 align-items-center mt-2" aria-label="Strony rejestru">';
    if($page>1)echo '<a class="btn btn-sm btn-outline-primary" href="'.e($link(['page'=>$page-1])).'">← Poprzednia</a>';
    echo '<span class="small">Strona '.e($page).' z '.e($pages).' · '.e($count).' rekordów</span>';
    if($page<$pages)echo '<a class="btn btn-sm btn-outline-primary" href="'.e($link(['page'=>$page+1])).'">Następna →</a>';
    echo '</nav><p class="small text-secondary">System jest rozpoznawany orientacyjnie na podstawie nagłówka User-Agent. Lokalizacja IP może być niedostępna na darmowym hostingu.</p>';
}
