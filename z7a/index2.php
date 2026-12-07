<?php require __DIR__.'/page.php'; page_start('Odczyt tekstu z MySQL'); ?>
<div class="myDiv" id="date">—</div><?php include __DIR__.'/controls.php'; ?>
<p><a href="formularz.php" target="_blank" rel="noopener">Otwórz formularz w nowej karcie</a></p>
<script src="client.js"></script><script>
connectSSE('text_from_db.php', data => { document.getElementById('date').textContent = data; }, () => { document.getElementById('date').textContent = '—'; });
</script><?php page_end(); ?>
