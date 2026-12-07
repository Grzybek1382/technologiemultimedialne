<?php require __DIR__.'/page.php'; page_start('NOWA SCADA – wizualizacja SSE / CSV'); ?>
<p>Podkład budowlany – pięć przykładowych pomieszczeń, każde odpowiada pomiarowi x1–x5. Wartości są aktualizowane po odebraniu zdarzenia CSV.</p>
<svg class="plan" viewBox="0 0 760 470" role="img" aria-label="Schemat pięciu pomieszczeń i wartości pomiarów">
<rect x="25" y="25" width="710" height="420" fill="#fff" stroke="#344054" stroke-width="8"/>
<?php $rooms=[[25,25,240,200],[265,25,235,200],[500,25,235,200],[25,225,355,220],[380,225,355,220]]; foreach($rooms as $j=>$r): $n=$j+1; [$x,$y,$w,$hh]=$r; $cx=$x+$w/2; $cy=$y+$hh/2; ?>
<g><rect x="<?= $x+4 ?>" y="<?= $y+4 ?>" width="<?= $w-8 ?>" height="<?= $hh-8 ?>" fill="#e9f1fb" stroke="#344054" stroke-width="3"/><text x="<?= $cx ?>" y="<?= $cy-22 ?>" font-size="17" text-anchor="middle">Pomieszczenie <?= $n ?> · x<?= $n ?></text><text id="sensor<?= $n ?>" x="<?= $cx ?>" y="<?= $cy+30 ?>" font-size="39" font-weight="bold" fill="#075aa5" text-anchor="middle">—</text></g>
<?php endforeach; ?>
<!-- Umowne oznaczenia wejść na planie -->
<g stroke="#fff" stroke-width="9"><path d="M120 225h55 M325 225h55 M570 225h55 M380 320v55 M325 445h60"/></g></svg>
<?php include __DIR__.'/controls.php'; ?>
<label>Ostatnie zdarzenie CSV</label><div class="myDiv" id="raw">—</div><p><a href="formularz_scada.php" target="_blank" rel="noopener">FORMULARZ SCADA – nowa karta</a></p>
<script src="client.js"></script><script src="measurements.js"></script><script>
connectSSE('csv_from_db.php', data => { const v=parseMeasurements(data,'csv'); document.getElementById('raw').textContent=data; v.forEach((n,i)=>document.getElementById('sensor'+(i+1)).textContent=n); }, () => { document.getElementById('raw').textContent='—'; for(let i=1;i<=5;i++)document.getElementById('sensor'+i).textContent='—'; });
</script><?php page_end(); ?>
