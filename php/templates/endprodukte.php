<?php

use App\Core\Csrf;
use App\Core\View;
use App\Domain\Anzeige;
use App\Domain\Einheiten;
use App\Domain\Gruppe;
use App\Domain\Kategorie;

$titel = 'Endprodukte';
$aktiv = 'endprodukte';

$verpackungsOptionen = [];
foreach ($artikel as $a) {
    if ($a->kategorie === Kategorie::VERPACKUNG && Einheiten::gruppe($a->gebindeEinheit) === Gruppe::STUECK) {
        $verpackungsOptionen[$a->id] = $a->name;
    }
}

$verpackungsZeilen = [];
if ($bearbeiten !== null) {
    foreach ($bearbeiten->verpackung as $v) {
        $verpackungsZeilen[] = ['artikelId' => $v->artikelId, 'anzahl' => $v->anzahl];
    }
}
for ($i = 0; $i < 3; $i++) {
    $verpackungsZeilen[] = ['artikelId' => 0, 'anzahl' => ''];
}

ob_start();
?>
<h2>Endprodukte</h2>

<?php if (!empty($meldung)): ?><div class="meldung"><?= View::e($meldung) ?></div><?php endif; ?>
<?php if (!empty($fehler)): ?><div class="fehler"><?= View::e($fehler) ?></div><?php endif; ?>

<form class="karte" method="post" action="/endprodukte">
  <?= Csrf::field() ?>
  <input type="hidden" name="aktion" value="speichern">
  <input type="hidden" name="id" value="<?= View::e($bearbeiten?->id ?? '') ?>">
  <div class="zeile">
    <div>
      <label>Name</label>
      <input name="name" value="<?= View::e($bearbeiten?->name ?? '') ?>" required>
    </div>
    <div>
      <label>Rezept</label>
      <select name="rezept_id" required>
        <option value=""></option>
        <?php foreach ($rezepte as $r): ?>
          <option value="<?= (int) $r->id ?>" <?= ($bearbeiten?->rezeptId ?? 0) === $r->id ? 'selected' : '' ?>><?= View::e($r->name) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label>Füllmenge (ml)</label>
      <input name="fuellmenge_ml" value="<?= View::e($bearbeiten?->fuellmengeMl ?? '') ?>" required>
    </div>
  </div>

  <h3>Verpackung</h3>
  <table>
    <thead><tr><th>Verpackung</th><th>Anzahl</th></tr></thead>
    <tbody>
    <?php foreach ($verpackungsZeilen as $zeile): ?>
      <tr>
        <td>
          <select name="verpackung_artikel[]">
            <option value="0"></option>
            <?php foreach ($verpackungsOptionen as $id => $name): ?>
              <option value="<?= (int) $id ?>" <?= $zeile['artikelId'] === $id ? 'selected' : '' ?>><?= View::e($name) ?></option>
            <?php endforeach; ?>
          </select>
        </td>
        <td><input name="verpackung_anzahl[]" value="<?= View::e($zeile['anzahl']) ?>"></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <button class="primar" type="submit">Speichern</button>
  <?php if ($bearbeiten !== null): ?><a href="/endprodukte">Abbrechen</a><?php endif; ?>
</form>

<table>
  <thead>
    <tr><th>Endprodukt</th><th>Rezept</th><th>Füllmenge</th><th>Inhalt</th><th>Verpackung</th><th>Herstellkosten je Gebinde</th><th></th></tr>
  </thead>
  <tbody>
  <?php foreach ($kalkulationen as $k): ?>
    <tr>
      <td><?= View::e($k->endprodukt->name) ?></td>
      <td><?= View::e($k->rezept->rezept->name) ?></td>
      <td><?= View::e(Anzeige::zahl($k->endprodukt->fuellmengeMl) . ' ml') ?></td>
      <td><?= View::e(Anzeige::euro($k->inhaltskosten)) ?></td>
      <td><?= View::e(Anzeige::euro($k->verpackungskosten())) ?></td>
      <td><?= View::e(Anzeige::euro($k->herstellkosten())) ?></td>
      <td>
        <a href="/endprodukte?bearbeiten=<?= (int) $k->endprodukt->id ?>">Bearbeiten</a>
        <form method="post" action="/endprodukte" style="display:inline">
          <?= Csrf::field() ?>
          <input type="hidden" name="aktion" value="loeschen">
          <input type="hidden" name="id" value="<?= (int) $k->endprodukt->id ?>">
          <button class="gefahr" type="submit">Löschen</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php
$inhalt = ob_get_clean();
require __DIR__ . '/layout.php';