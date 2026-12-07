<?php require __DIR__.'/page.php'; page_start('Formularz – tekst do bazy'); ?>
<?php if(isset($_GET['ok'])) echo '<p class="ok">Dodano rekord.</p>'; ?>
<form action="dodaj.php" method="post"><label for="text1">Tekst (text1)</label><textarea id="text1" name="text1" maxlength="255" required></textarea><p><button type="submit">Dodaj</button></p></form><p><a href="index2.php" target="_blank" rel="noopener">Otwórz klienta SSE</a></p>
<?php page_end(); ?>
