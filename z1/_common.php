<?php
// Z1 korzysta z tej samej konfiguracji MySQL i tabeli users co Z2-Z7.
require_once __DIR__ . '/../_app/bootstrap.php';
function z1h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function z1_header(string $title): void {
    echo '<!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>Wajer</title></head><body>';
}
function z1_footer(): void {
    echo '<p style="margin-top:30px"><a href="index.php">Powrót do z1</a> | <a href="../index.php">Powrót do listy zadań</a></p></body></html>';
}
function z1_form(string $action, string $title='Formularz logowania'): void {
    z1_header($title);
    echo z1h($title) . '<form method="post" action="'.z1h($action).'">';
    echo 'Login:<input type="text" name="user" size="20" autocomplete="username"><br>';
    echo 'Hasło:<input type="password" name="pass" size="20" autocomplete="current-password"><br>';
    echo '<input type="submit" value="Send"></form>';
    z1_footer();
}
function z1_db_error(): void { http_response_code(503); echo '<p>Błąd połączenia z bazą danych. Sprawdź config.php oraz import database.sql.</p>'; }
