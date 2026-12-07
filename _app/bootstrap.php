<?php
declare(strict_types=1);
$CONFIG = require dirname(__DIR__) . '/config.php';
date_default_timezone_set($CONFIG['timezone'] ?? 'Europe/Warsaw');
// Każde laboratorium ma własną sesję i opcjonalnie osobną bazę MySQL.
// Nie zmieniamy sesji wewnątrz jednego zadania; katalogi /z1–/z7 są niezależne.
function app_module(): string {
    $path = (string)($_SERVER['SCRIPT_NAME'] ?? '');
    if (preg_match('~/(z[1-7])(?:/|$)~', $path, $matches)) return $matches[1];
    return 'root';
}
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('PW_PORTAL_' . strtoupper(app_module()));
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
function db(): PDO {
    static $connections = [];
    global $CONFIG;
    $module = app_module();
    if (!isset($connections[$module])) {
        $dbSettings = $CONFIG;
        // Uzupełnij tablicę databases w config.php, aby rozdzielić bazy.
        // Brak tablicy = zachowanie dotychczasowego trybu jednej bazy.
        if (isset($CONFIG['databases']) && is_array($CONFIG['databases'])) {
            $profile = $CONFIG['databases'][$module] ?? null;
            if (is_string($profile)) $dbSettings['db_name'] = $profile;
            elseif (is_array($profile)) $dbSettings = array_merge($dbSettings, $profile);
            else { http_response_code(503); exit('Nie skonfigurowano osobnej bazy dla zadania ' . htmlspecialchars($module, ENT_QUOTES, 'UTF-8')); }
        }
        try {
            $connections[$module] = new PDO('mysql:host='.$dbSettings['db_host'].';dbname='.$dbSettings['db_name'].';charset=utf8mb4',
                $dbSettings['db_user'],$dbSettings['db_pass'],[
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]);
        } catch (PDOException $e) {
            http_response_code(503);
            exit('Brak połączenia z bazą zadania '.htmlspecialchars($module,ENT_QUOTES,'UTF-8').'. Sprawdź config.php i odpowiedni plik SQL.');
        }
    }
    return $connections[$module];
}
function e($s): string {return htmlspecialchars((string)$s, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8');}
function url(string $path=''): string {global $CONFIG; return rtrim($CONFIG['base_url'],'/').'/'.ltrim($path,'/');}
function jump(string $path): never {header('Location: '.url($path));exit;}
function csrf(): string {return $_SESSION['csrf'] ??= bin2hex(random_bytes(24));}
function csrf_field(): string {return '<input type="hidden" name="csrf" value="'.e(csrf()).'">';}
function verify_csrf(): void {if(!hash_equals(csrf(),(string)($_POST['csrf']??''))) {http_response_code(419);exit('Nieprawidłowy token formularza. Odśwież stronę.');}}
function is_post(): bool {return ($_SERVER['REQUEST_METHOD']??'GET')==='POST';}
function run(string $sql,array $args=[]): PDOStatement {$stmt=db()->prepare($sql);$stmt->execute($args);return $stmt;}
function user(): ?array {
    if (empty($_SESSION['uid'])) return null;
    static $cache=[];$id=(int)$_SESSION['uid'];
    if(!array_key_exists($id,$cache)) $cache[$id]=run('SELECT id,username,role,worker,avatar_path FROM users WHERE id=?',[$id])->fetch()?:null;
    return $cache[$id];
}
function uid(): int {return (int)(user()['id']??0);}
function admin(): bool {return (user()['role']??'')==='admin';}
function must_login(string $return='z2/login.php'): void {if (!user()) jump($return);}
function must_admin(): void {must_login();if(!admin()){http_response_code(403);exit('Tylko administrator ma dostęp.');}}
function flash(string $msg,string $kind='ok'): void {$_SESSION['flashes'][]=[$msg,$kind];}
function flashes(): void {foreach($_SESSION['flashes']??[] as [$m,$k])echo '<div class="alert '.e($k).'">'.e($m).'</div>';unset($_SESSION['flashes']);}
function ip_addr(): string {return substr((string)($_SERVER['REMOTE_ADDR']??''),0,45);}
function browser_name(string $ua): string {
    foreach(['Edg/'=>'Edge','OPR/'=>'Opera','Chrome/'=>'Chrome','Firefox/'=>'Firefox','Safari/'=>'Safari'] as $find=>$name){
        if(($pos=strpos($ua,$find))!==false){preg_match('/'.preg_quote($find,'/').'([0-9.]+)/',substr($ua,$pos),$m);return $name.' '.($m[1]??'');}
    }
    return 'Inna ('.substr($ua,0,110).')';
}
function log_visit(string $event='wizyta',string $login=''): void {
    try {
        run('INSERT INTO visits (user_id,login_name,event,ip,browser,lang,user_agent,created_at) VALUES (?,?,?,?,?,?,?,NOW())',
          [uid()?:null,$login?: (user()['username']??null),$event,ip_addr(),browser_name((string)($_SERVER['HTTP_USER_AGENT']??'')),substr((string)($_SERVER['HTTP_ACCEPT_LANGUAGE']??'-'),0,40),substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,255)]);
        // Zadanie 3: drugi, rozbudowany rejestr geolokalizacji i parametrów przeglądarki.
        // Nie przechwytujemy haseł, formularzy ani innych danych prywatnych.
        // Jeśli nowa tabela jeszcze nie została zaimportowana, pozostałe strony nadal działają.
        try {
            run('INSERT INTO goscieportalu (ipaddress,`datetime`,user_id,login_name,event,browser,user_agent,lang) VALUES (?,NOW(),?,?,?,?,?,?)',
                [ip_addr(),uid()?:null,$login?: (user()['username']??null),$event,
                 browser_name((string)($_SERVER['HTTP_USER_AGENT']??'')),
                 substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,255),
                 substr((string)($_SERVER['HTTP_ACCEPT_LANGUAGE']??''),0,40)]);
            $GLOBALS['pw_guest_log_id'] = (int)db()->lastInsertId();
        } catch (Throwable $ignored) { /* brak tabeli z3 nie może powodować HTTP 500 */ }
    } catch(Throwable $e) { /* Wizyta nie powinna blokować strony */ }
}
function pw_guest_client_script(): void {
    $id = (int)($GLOBALS['pw_guest_log_id'] ?? 0);
    if ($id <= 0) return;
    $_SESSION['pw_z3_last_ids'] = array_slice(array_values(array_unique(array_merge(
        (array)($_SESSION['pw_z3_last_ids'] ?? []), [$id]
    ))), -12);
     $module=app_module();
    $data = ['id'=>$id,'csrf'=>csrf(),'url'=>url((in_array($module,['z3','z4','z5','z6','z7'],true)?$module:'z3').'/collect.php')];
    echo '<script>window.PW_GUEST_DATA='.json_encode($data,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).';</script>';
    echo '<script defer src="'.e(url('z3/guest.js')).'"></script>';
}
function page_start(string $title,string $module='z2',bool $wide=false): void {
    $u=user();
    log_visit();
    echo '<!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>'.e($title).' – Patryk Wajer</title><link rel="stylesheet" href="'.e(url('_app/assets/style.css')).'">';
    if($module==='z6')echo '<link rel="stylesheet" href="'.e(url('_app/assets/music.css')).'">';
    echo '</head>';
    echo '<body class="'.($module==='z6'?'music':'classic').'">';
    if ($module==='z6') {
        $items=[['z6/index.php','⌂','Strona główna'],['z6/select.php','☷','Katalog utworów'],['z6/upload.php','☁','Wgraj utwór'],['z6/playlists.php','☷','Playlisty'],['z6/goscie.php','◷','Logowania'],['index.php','←','Lista zadań']];
        $current=(string)($_SERVER['SCRIPT_NAME']??'');
        echo '<aside class="m-side"><a class="m-brand" href="'.e(url('z6/index.php')).'">♫ <span>MySpotify</span></a><div class="m-nav">';
        foreach($items as [$to,$ico,$label]) echo '<a '.(str_ends_with($current,'/'.$to)?'class="active"':'').' href="'.e(url($to)).'"><span>'.e($ico).'</span>'.e($label).'</a>';
        echo '</div><div class="m-person">'.($u?'<span class="m-dot">'.e(mb_initial($u['username'])).'</span><div>'.e($u['username']).'<small>'.e($u['role']).'</small></div><a href="'.e(url(($module==='z6'?'z6':($module==='z5'?'z5':($module==='z4'?'z4':($module==='z3'?'z3':'z2')))).'/logout.php')).'">⇥</a>':'<a href="'.e(url('z6/login.php')).'">Zaloguj się</a>').'</div></aside><main class="m-main">';
    } else {
        echo '<nav class="navbar"><a href="'.e(url('index.php')).'">Strona główna</a>';
        if ($module==='z4') {
            if($u){echo '<a href="'.e(url('z4/index.php')).'">Panel z4</a><div class="dropdown"><span>Monitorowanie ▾</span><div class="dropdown-menu"><a href="'.e(url('z4/monitor.php')).'">Lista usług</a><a href="'.e(url('z4/dodaj1.php')).'">Dodaj host</a><a href="'.e(url('z4/kasuj1.php')).'">Usuń host</a></div></div><a href="'.e(url('z4/goscie.php')).'">Goście portalu</a>';if(admin())echo '<a href="'.e(url('z4/staff.php')).'">Pracownicy</a>';}
        } elseif($module==='z5') {
            echo '<a href="'.e(url('z5/index.php')).'">Mój dysk</a><a href="'.e(url('z5/select.php')).'">Wgraj plik</a><a href="'.e(url('z5/udostepnianie.php')).'">Udostępnianie</a>';
        } elseif($module==='z3') echo '<a href="'.e(url('z3/index.php')).'">Panel z3</a><a href="'.e(url('z3/goscie.php')).'">Goście portalu</a>';
        if(!$u)echo '<a href="'.e(url($module.'/login.php')).'">Logowanie</a><a href="'.e(url($module.'/register.php')).'">Rejestracja</a>';
        else echo '<span class="who">['.e($u['username']).($u['role']==='admin'?': admin':'').']</span><a href="'.e(url(($module==='z6'?'z6':($module==='z5'?'z5':($module==='z4'?'z4':($module==='z3'?'z3':'z2')))).'/logout.php')).'">Wylogowanie ⇥</a>';
        echo '</nav><main class="'.($wide?'wcontainer':'container').'">';
    }
    flashes();
}
function page_end(string $module='z2'): void {
    if ($module==='z6') {
       echo '</main><div class="music-player"><div class="playing-art" id="pArt">♫</div><div class="playing-meta"><strong id="pTitle">Nie odtwarzasz żadnej piosenki</strong><small id="pArtist">Wybierz utwór z katalogu</small></div><div class="music-controls"><div><button type="button" id="pPrev">Ⅰ◀</button><button type="button" id="pToggle" class="round">▶</button><button type="button" id="pNext">▶Ⅰ</button></div><div class="progress"><span id="pCurrent">0:00</span><input type="range" id="pSeek" min="0" max="100" value="0"><span id="pDuration">0:00</span></div></div><div class="p-extra"><button type="button" id="pAuto" aria-pressed="true" title="Automatyczne odtwarzanie następnego utworu">Autoplay: WŁ.</button><span>Patryk Wajer ♫</span></div><audio id="audio"></audio></div>';
       echo '<script src="'.e(url('_app/assets/music.js')).'"></script>';
    } else {
       echo '</main><footer class="footer"><span>Patryk Wajer · '.($module==='z4'?'Zadanie 4 (z4) · Monitorowanie usług w sieciach IP':($module==='z5'?'Zadanie 5 (z5) · MyCloud – dysk sieciowy':($module==='z3'?'Zadanie 3 (z3) · Rejestr wizyt':'Projekt PHP · Zadanie 2 (z2)'))).'</span>';
       if($module==='z4') echo '<span class="sound-set">Ostrzeganie dźwiękowe: <b id="soundState">włączone</b> <label>♫ <select id="soundChoice"><option value="1">Dźwięk 1</option><option value="2">Dźwięk 2</option><option value="3">Dźwięk 3</option></select></label> <button type="button" id="soundBtn">Wyłącz</button> <button type="button" id="soundTest">▶ Test dźwięku</button></span>';
       elseif($module==='z5'&&user())echo '<span>Zalogowany: <b>'.e(user()['username']).'</b></span>';
       echo '</footer>';
       if($module==='z4') {
           echo '<script>window.MON_URL=window.MON_URL||'.json_encode(url('z4/check.php')).';</script>';
           echo '<script>window.MON_ALERTS='.json_encode(['1'=>url('_app/assets/alerts/1.mp3'),'2'=>url('_app/assets/alerts/2.mp3'),'3'=>url('_app/assets/alerts/3.mp3')],JSON_UNESCAPED_SLASHES).';</script>';
           echo '<script src="'.e(url('_app/assets/monitor.js')).'"></script>';
       }
    }
    pw_guest_client_script();
    echo '</body></html>';
}
function mb_initial(string $s):string {return function_exists('mb_substr')?mb_strtoupper(mb_substr($s,0,1)):strtoupper(substr($s,0,1));}
function table_begin(array $cols): void {echo '<div class="table-scroll"><table><thead><tr>';foreach($cols as $c)echo '<th>'.e($c).'</th>';echo '</tr></thead><tbody>';}
function table_end(): void {echo '</tbody></table></div>';}
function valid_host(string $host): bool {return (bool)preg_match('/^[a-z0-9][a-z0-9.\-]{0,251}$/i',$host) && !str_contains($host,'..');}
function port_valid($port): bool {return ctype_digit((string)$port)&&(int)$port>=1&&(int)$port<=65535;}
function require_storage():void {foreach(['avatars','cloud','music'] as $dir)if(!is_dir(dirname(__DIR__).'/storage/'.$dir))mkdir(dirname(__DIR__).'/storage/'.$dir,0750,true);}
