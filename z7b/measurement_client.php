<?php require __DIR__.'/page.php'; page_start('KLIENT '.strtoupper($format).' – SSE'); ?>
<label>Cała odebrana wiadomość (x0)</label><div class="myDiv" id="x0">—</div>
<?php for($i=1;$i<=5;$i++): ?><label>x<?= $i ?></label><div class="myDiv" id="x<?= $i ?>">—</div><?php endfor; ?>
<?php include __DIR__.'/controls.php'; ?><p><a href="formularz.php" target="_blank" rel="noopener">Otwórz formularz w nowej karcie</a></p>
<script src="client.js"></script><script src="measurements.js"></script><script>
const format = <?= json_encode($format) ?>;
connectSSE(format + '_from_db.php', data => {
    const v = parseMeasurements(data, format);
    document.getElementById('x0').textContent = data;
    for (let i=1;i<=5;i++) document.getElementById('x'+i).textContent = v[i-1];
}, () => { for(let i=0;i<=5;i++) document.getElementById('x'+i).textContent = '—'; });
</script><?php page_end(); ?>
