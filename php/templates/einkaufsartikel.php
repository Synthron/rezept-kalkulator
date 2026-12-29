<?php

use App\Core\Csrf;
use App\Core\View;
use App\Domain\Anzeige;
use App\Domain\Einheiten;
use App\Domain\Kalkulator;

$titel = 'Einkaufsartikel';
$aktiv = 'einkaufsartikel';
$einheitenListe = Einheiten::EINHEITEN_LISTE;
// Formularwerte: fehlgeschlagene Eingabe hat Vorrang vor dem zu bearbeitenden Artikel.
$formular = $eingabe ?? [
    'id'              => (string) ($bearbeiten?->id ?? ''),
    'name'            => $bearbeiten?->name ?? '',
    'kategorie'       => $bearbeiten?->kategorie->value ?? 'zutat',
    'gebinde_menge'   => $bearbeiten?->gebindeMenge ?? '',
    'gebinde_einheit' => $bearbeiten?->gebindeEinheit ?? '',
    'gebinde_preis'   => $bearbeiten?->gebindePreis ?? '',
    'lieferant'       => $bearbeiten?->lieferant ?? '',
    'notiz'           => $bearbeiten?->notiz ?? '',
];
ob_start();
?>
<h2>Einkaufsartikel</h2>

<?php if (!empty($meldung)): ?><div class="meldung"><?= View::e($meldung) ?></div><?php endif; ?>
<?php if (!empty($fehler)): ?><div class="fehler"><?= View::e($fehler) ?></div><?php endif; ?>

<form class="karte" method="post" action="/einkaufsartikel">
  <?= Csrf::field() ?>
  <input type="hidden" name="aktion" value="speichern">
  <input type="hidden" name="id" value="<?= View::e($formular['id']) ?>">
  <div class="zeile">
    <div>
      <label>Name</label>
      <input name="name" value="<?= View::e($formular['name']) ?>" required>
    </div>
    <div>
      <label>Kategorie</label>
      <select name="kategorie">
        <option value="zutat" <?= $formular['kategorie'] === 'zutat' ? 'selected' : '' ?>>Zutat</option>
        <option value="verpackung" <?= $formular['kategorie'] === 'verpackung' ? 'selected' : '' ?>>Verpackung</option>
      </select>
    </div>
  </div>
  <div class="zeile">
    <div>
      <label>Gebindegröße</label>
      <input name="gebinde_menge" value="<?= View::e($formular['gebinde_menge']) ?>" required>
    </div>
    <div>
      <label>Einheit</label>
      <select name="gebinde_einheit">
        <?php foreach ($einheitenListe as $e): ?>
          <option value="<?= View::e($e) ?>" <?= $formular['gebinde_einheit'] === $e ? 'selected' : '' ?>><?= View::e($e) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label>Gebindepreis (€)</label>
      <input name="gebinde_preis" value="<?= View::e($formular['gebinde_preis']) ?>" required>
    </div>
  </div>
  <div class="zeile">
    <div>
      <label>Lieferant</label>
      <input name="lieferant" value="<?= View::e($formular['lieferant']) ?>">
    </div>
    <div>
      <label>Notiz</label>
      <input name="notiz" value="<?= View::e($formular['notiz']) ?>">
    </div>
  </div>
  <button class="primar" type="submit">Speichern</button>
  <?php if ($formular['id'] !== ''): ?><a href="/einkaufsartikel">Abbrechen</a><?php endif; ?>
</form>

<table>
  <thead>
    <tr><th>Name</th><th>Kategorie</th><th>Gebinde</th><th>Preis je Einheit</th><th>Lieferant</th><th>Notiz</th><th></th></tr>
  </thead>
  <tbody>
  <?php foreach ($artikel as $a): ?>
    <tr>
      <td><?= View::e($a->name) ?></td>
      <td><?= View::e($a->kategorie->value) ?></td>
      <td><?= View::e(Anzeige::zahl($a->gebindeMenge) . ' ' . $a->gebindeEinheit) ?></td>
      <td><?= View::e(Anzeige::preisText(Kalkulator::preisProBasiseinheit($a), $a->gebindeEinheit)) ?></td>
      <td><?= View::e($a->lieferant) ?></td>
      <td><?= View::e($a->notiz) ?></td>
      <td>
        <a href="/einkaufsartikel?bearbeiten=<?= (int) $a->id ?>">Bearbeiten</a>
        <form method="post" action="/einkaufsartikel" style="display:inline">
          <?= Csrf::field() ?>
          <input type="hidden" name="aktion" value="loeschen">
          <input type="hidden" name="id" value="<?= (int) $a->id ?>">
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