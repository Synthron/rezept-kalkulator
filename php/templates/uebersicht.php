<?php

use App\Core\View;
use App\Domain\Anzeige;

$titel = 'Übersicht';
$aktiv = 'uebersicht';
ob_start();
?>
<h2>Übersicht</h2>

<h3>Endprodukte</h3>
<table>
  <thead>
    <tr>
      <th>Endprodukt</th><th>Rezept</th><th>Füllmenge</th><th>Inhalt</th><th>Verpackung</th><th>Herstellkosten je Gebinde</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($endprodukte as $k): ?>
    <tr>
      <td><?= View::e($k->endprodukt->name) ?></td>
      <td><?= View::e($k->rezept->rezept->name) ?></td>
      <td><?= View::e(Anzeige::zahl($k->endprodukt->fuellmenge) . ' ' . $k->endprodukt->fuellmengeEinheit) ?></td>
      <td><?= View::e(Anzeige::euro($k->inhaltskosten)) ?></td>
      <td><?= View::e(Anzeige::euro($k->verpackungskosten())) ?></td>
      <td><?= View::e(Anzeige::euro($k->herstellkosten())) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<h3>Rezepte</h3>
<table>
  <thead>
    <tr>
      <th>Name</th><th>Ausbeute</th><th>Zutaten</th><th>Chargenkosten</th><th>Kosten je Einheit</th><th>Notiz</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($rezepte as $k): ?>
    <tr>
      <td><?= View::e($k->rezept->name) ?></td>
      <td><?= View::e(Anzeige::zahl($k->rezept->ausbeuteMenge) . ' ' . $k->rezept->ausbeuteEinheit) ?></td>
      <td><?= count($k->rezept->positionen) ?></td>
      <td><?= View::e(Anzeige::euro($k->chargenkosten)) ?></td>
      <td><?= View::e(Anzeige::preisText($k->preisProBasiseinheit, $k->rezept->ausbeuteEinheit)) ?></td>
      <td><?= View::e($k->rezept->notiz) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php
$inhalt = ob_get_clean();
require __DIR__ . '/layout.php';