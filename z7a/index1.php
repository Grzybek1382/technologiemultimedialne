<?php require __DIR__.'/page.php'; page_start('AJAX – odczyt JSON'); ?>
<p>Informacja: <span class="status" id="value">—</span></p><p class="state" id="state">Oczekiwanie…</p><p class="note">Zmień imię w pliku my_file.json na hostingu (np. John na Adam) i obserwuj tę stronę bez odświeżania.</p>
<script src="jquery.min.js"></script><script>
(function () {
    let pending = false;
    function poll() {
        if (pending) return; pending = true;
        $.ajax({url: 'my_file.json', dataType: 'json', type: 'GET', cache: false, timeout: 8000,
            success: function(data) { $('.status').text(data.imie); $('#state').text('Odczyt: ' + new Date().toLocaleTimeString('pl-PL')); },
            error: function() { $('#state').text('Błąd pobierania JSON – ponawiam.'); },
            complete: function() { pending = false; }
        });
    }
    poll(); setInterval(poll, 2000);
})();
</script><?php page_end(); ?>
