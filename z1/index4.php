<?php
require_once __DIR__.'/_common.php';
// Dostęp tylko po uwierzytelnieniu z index3.php / weryfikuj3.php.
if (empty($_SESSION['loggedin'])) {header('Location: index3.php');exit;}
z1_header('Strona portalu');
?>
<h3>Strona portalu chroniona sesją</h3>
<p><strong>Jestem zalogowany.</strong></p>
<p>Witaj, <?=z1h($_SESSION['z1_username']??'użytkowniku')?>!</p>
<p>Ta strona wymaga aktywnej sesji. Po wylogowaniu otwarcie index4.php ponownie powinno przenieść Cię do logowania.</p>
<p><a href="logout.php">Wyloguj się</a></p>
<?php z1_footer(); ?>
