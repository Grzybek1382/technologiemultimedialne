<?php require __DIR__.'/page.php'; page_start($scada?'FORMULARZ SCADA':'FORMULARZ – pomiary'); ?>
<?php if(isset($_GET['ok'])) echo '<p class="ok">Dodano pomiary do bazy.</p>'; ?>
<form action="add.php" method="post"><input type="hidden" name="scada" value="<?= $scada?'1':'0' ?>"><div class="fields"><?php for($i=1;$i<=5;$i++): ?><div><label for="x<?= $i ?>">x<?= $i ?><?= $scada?' – pomieszczenie '.$i:'' ?></label><input id="x<?= $i ?>" name="x<?= $i ?>" type="number" step="any" required value="<?= 10+$i ?>"></div><?php endfor; ?></div><p><button type="submit">Dodaj pomiary</button></p></form>
<p><a href="<?= $scada?'index4.php':'index1.php' ?>" target="_blank" rel="noopener">Otwórz podgląd w nowej karcie</a></p><?php page_end(); ?>
