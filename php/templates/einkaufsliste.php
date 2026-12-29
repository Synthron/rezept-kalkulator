<?php

use App\Core\Csrf;
use App\Core\View;
use App\Domain\Anzeige;
use App\Domain\Einheiten;

$titel = 'Einkaufsliste';
$aktiv = 'einkaufsliste';
ob_start();
?>
<h2>Einkaufsliste</h2>

<?php if (!empty($fehler)): ?><div class="fehler"><?= View::e($fehler) ?></div><?php endif; ?>

<form class="karte" method="post" action="/einkaufsliste">
  <?= Csrf::field() ?>

  <h3>Endprodukte (Anzahl Gebinde)</h3>
  <table>
    <thead><tr><th>Endprodukt</th><th>Anzahl</th></tr></thead>
    <tbody>
    <?php foreach ($endprodukte as $e): ?>
      <tr>
        <td><?= View::e($e->name) ?></td>
        <td><input name="endprodukt_anzahl[<?= (int) $e->id ?>]" value="<?= View::e($anzahlen[$e->id] ?? '') ?>" inputmode="decimal"></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <h3>Rezepte (Menge in Basiseinheit)</h3>
  <table>
    <thead><tr><th>Rezept</th><th>Menge (<?= View::e('g/ml/Stk') ?>)</th></tr></thead>
    <tbody>
    <?php foreach ($rezepte as $r): ?>
      <tr>
        <td><?= View::e($r->name) ?></td>
        <td><input name="rezept_menge[<?= (int) $r->id ?>]" value="<?= View::e($mengen[$r->id] ?? '') ?>" inputmode="decimal"></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <button class="primar" type="submit">Berechnen</button>
</form>

<?php if ($positionen !== []): ?>
  <h3>Einkaufsartikel</h3>
  <table>
    <thead>
      <tr><th>Artikel</th><th>Bedarf</th><th>Gebinde</th><th>Einkaufskosten</th><th>Verbrauchskosten</th></tr>
    </thead>
    <tbody>
    <?php foreach ($positionen as $p): ?>
      <tr>
        <td><?= View::e($p->artikel->name) ?></td>
        <td><?= View::e(Anzeige::mengeText($p->mengeBasis, $p->artikel->gebindeEinheit)) ?></td>
        <td><?= $p->gebindeAnzahl() ?> × <?= View::e(Anzeige::zahl($p->artikel->gebindeMenge) . ' ' . $p->artikel->gebindeEinheit) ?></td>
        <td><?= View::e(Anzeige::euro($p->einkaufskosten())) ?></td>
        <td><?= View::e(Anzeige::euro($p->verbrauchskosten())) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr>
        <td colspan="3"><strong>Summe</strong></td>
        <td><strong><?= View::e(Anzeige::euro($summeEinkauf)) ?></strong></td>
        <td><strong><?= View::e(Anzeige::euro($summeVerbrauch)) ?></strong></td>
      </tr>
    </tfoot>
  </table>

  <h3>Herzustellende Chargen</h3>
  <table>
    <thead><tr><th>Rezept</th><th>Menge</th><th>Chargen</th></tr></thead>
    <tbody>
    <?php foreach ($chargen as $c): ?>
      <tr>
        <td><?= View::e($c['name']) ?></td>
        <td><?= View::e($c['menge']) ?></td>
        <td><?= View::e(Anzeige::zahl($c['anzahl'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
<?php
$inhalt = ob_get_clean();
require __DIR__ . '/layout.php';