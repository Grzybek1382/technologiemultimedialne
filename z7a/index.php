<?php require __DIR__.'/page.php'; page_start('Zadanie 7a – AJAX i inne technologie'); ?>
<ul><li><a href="index1.php">1. AJAX – cykliczny odczyt pliku JSON</a></li><li><a href="my_file.json">Plik my_file.json</a></li><li><a href="index2.php">2. Odczyt tekstu z bazy (EventSource / SSE)</a></li><li><a href="formularz.php">3. FORMULARZ – dodawanie tekstu do bazy</a></li></ul>
<p class="note">W pierwszym etapie przeglądarka wysyła żądanie AJAX co 2 sekundy. W drugim serwer przesyła tekst jako zdarzenia SSE. Obie strony aktualizują dane bez przeładowania.</p>
<?php page_end(); ?>
