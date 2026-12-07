<?php
require_once __DIR__ . '/bootstrap.php';
function login_screen(string $module='z2'): void {
    if(user())jump($module.'/index.php');
    $error='';
    if(is_post()){
        verify_csrf();
        $name=trim((string)($_POST['username']??''));$pass=(string)($_POST['password']??'');
        if($name===''||$pass==='')$error='Podaj login i hasło (dowolne znaki, bez wymagań dotyczących składu).';
        else{
            $u=run('SELECT * FROM users WHERE username=?',[$name])->fetch();
            if(($u && (string)$u['password'] === $pass)){
                session_regenerate_id(true);$_SESSION['uid']=(int)$u['id'];
                log_visit('pomyślne',$name);jump($module.'/index.php');
            }
            log_visit('błędne',$name);$error='Nieprawidłowa nazwa użytkownika lub hasło.';
        }
    }
    page_start('Logowanie',$module);
    echo '<div class="card auth-card"><div class="card-title">Logowanie'.($module==='z4'?' (z4)':'').($module==='z6'?' do MySpotify':'').'</div><div class="card-body">';
    if($error)echo '<div class="alert err">'.e($error).'</div>';
    echo '<form method="post">'.csrf_field().'<div class="form-row"><label class="field">Nazwa użytkownika</label><input name="username" type="text" autocomplete="username" required value="'.e($_POST['username']??'').'"></div><div class="form-row"><label class="field">Hasło</label><input name="password" type="password" autocomplete="current-password" required></div><button type="submit" class="btn btn-primary btn-block">Zaloguj</button></form><p>Nie masz konta? <a href="'.e(url($module.'/register.php')).'">Zarejestruj się</a></p></div></div>';
    if(in_array($module,['z4','z6'],true))echo '<div class="center small muted" style="margin:15px">Konto administratora: <b>admin / admin</b><br>Konta testowe: <b>user1 / pass1, user2 / pass2</b></div>';
    page_end($module);
}
function register_screen(string $module='z2'): void {
    if(user())jump($module.'/index.php');
    $error='';
    if(is_post()){
        verify_csrf();
        $name=trim((string)($_POST['username']??''));$pass=(string)($_POST['password']??'');$confirm=(string)($_POST['confirm']??'');
        if($name===''||$pass==='')$error='Login i hasło nie mogą być puste.';
        elseif(strlen($name)>80)$error='Login jest zbyt długi (limit bazy: 80 znaków).';
        elseif($pass!==$confirm)$error='Hasła nie są identyczne.';
        else{
            try{
                $avatar=null;
                if(!empty($_FILES['avatar']['name'])){
                    $f=$_FILES['avatar'];
                    if($f['error']!==UPLOAD_ERR_OK||$f['size']>2*1024*1024)throw new RuntimeException('Avatar: maksymalny rozmiar to 2 MB.');
                    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
                    $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
                    if(!$ext)throw new RuntimeException('Avatar musi być plikiem JPG, PNG lub WEBP.');
                    require_storage();$avatar=bin2hex(random_bytes(12)).'.'.$ext;
                    if(!move_uploaded_file($f['tmp_name'],dirname(__DIR__).'/storage/avatars/'.$avatar))throw new RuntimeException('Nie udało się zapisać avatara.');
                }
                run('INSERT INTO users (username,`password`,avatar_path) VALUES (?,?,?)',[$name,$pass,$avatar]);
                flash('Konto zostało utworzone. Możesz się zalogować.');jump($module.'/login.php');
            }catch(PDOException $e){$error=$e->getCode()==='23000'?'Taka nazwa użytkownika już istnieje.':'Błąd bazy danych przy rejestracji.';}
            catch(Throwable $e){$error=$e->getMessage();}
        }
    }
    page_start('Rejestracja',$module);
    echo '<div class="card auth-card register"><div class="card-title">Rejestracja'.($module==='z4'?' (z4)':'').'</div><div class="card-body">';
    if($error)echo '<div class="alert err">'.e($error).'</div>';
    echo '<form method="post" enctype="multipart/form-data">'.csrf_field().'<div class="form-row"><label class="field">Nazwa użytkownika</label><input name="username" type="text" autocomplete="username" required value="'.e($_POST['username']??'').'"></div><div class="form-row"><label class="field">Hasło</label><input name="password" type="password" required></div><div class="form-row"><label class="field">Potwierdź hasło</label><input name="confirm" type="password" required></div><div class="form-row"><label class="field">Avatar (opcjonalny)</label><input name="avatar" type="file" accept="image/jpeg,image/png,image/webp"></div><button class="btn btn-primary" type="submit">Zarejestruj</button> <a href="'.e(url('index.php')).'" class="btn btn-secondary">Anuluj</a></form><p>Masz już konto? <a href="'.e(url($module.'/login.php')).'">Zaloguj się</a></p></div></div>';page_end($module);
}
