<?php require_once __DIR__.'/_common.php';z1_header('Rejestracja'); ?>
<h3>Rejestracja nowego użytkownika</h3>
<form method="post" action="add.php">
<label>Login: <input name="user" type="text" autocomplete="username" required></label><br>
<label>Hasło: <input name="pass" type="password" autocomplete="new-password" required></label><br>
<label>Powtórz hasło: <input name="pass2" type="password" autocomplete="new-password" required></label><br>
<button type="submit">Zarejestruj</button>
</form>
<p>Masz konto? <a href="index3.php">Zaloguj się</a></p>
<?php z1_footer(); ?>
