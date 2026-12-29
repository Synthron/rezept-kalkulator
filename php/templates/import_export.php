<?php

use App\Core\Csrf;
use App\Core\View;

$titel = 'Import / Export';
$aktiv = 'import-export';
ob_start();
?>
<h2>Import / Export</h2>

<?php if (!empty($meldung)): ?><div class="meldung"><?= View::e($meldung) ?></div><?php endif; ?>
<?php if (!empty($fehler)): ?><div class="fehler"><?= View::e($fehler) ?></div><?php endif; ?>

<?php if ($bericht !== null): ?>
  <div class="meldung">
    <strong>Importbericht</strong><br>
    Artikel neu: <?= count($bericht['artikel_neu']) ?><br>
    Artikel vorhanden: <?= count($bericht['artikel_vorhanden']) ?><br>
    Rezepte neu: <?= count($bericht['rezepte_neu']) ?><br>
    Rezepte vorhanden: <?= count($bericht['rezepte_vorhanden']) ?>
  </div>
<?php endif; ?>

<form class="karte" method="post" action="/import-export">
  <?= Csrf::field() ?>
  <input type="hidden" name="aktion" value="exportieren">
  <h3>Rezepte exportieren</h3>
  <table>
    <thead><tr><th>Exportieren</th><th>Rezept</th></tr></thead>
    <tbody>
    <?php foreach ($rezepte as $r): ?>
      <tr>
        <td><input type="checkbox" name="rezept_ids[]" value="<?= (int) $r->id ?>"></td>
        <td><?= View::e($r->name) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <button class="primar" type="submit">Als JSON herunterladen</button>
</form>

<form class="karte" method="post" action="/import-export" enctype="multipart/form-data">
  <?= Csrf::field() ?>
  <input type="hidden" name="aktion" value="importieren">
  <h3>Rezepte importieren</h3>
  <label>JSON-Datei</label>
  <input type="file" name="datei" accept="application/json,.json" required>
  <button class="primar" type="submit">Importieren</button>
</form>
<?php
$inhalt = ob_get_clean();
require __DIR__ . '/layout.php';