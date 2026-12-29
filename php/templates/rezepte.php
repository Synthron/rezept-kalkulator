<?php

use App\Core\Csrf;
use App\Core\View;
use App\Domain\Anzeige;
use App\Domain\Einheiten;

$titel = 'Rezepte';
$aktiv = 'rezepte';
$einheitenListe = Einheiten::EINHEITEN_LISTE;

// Formularwerte: fehlgeschlagene Eingabe hat Vorrang vor dem zu bearbeitenden Rezept.
$formular = $eingabe ?? [
    'id'               => (string) ($bearbeiten?->id ?? ''),
    'name'             => $bearbeiten?->name ?? '',
    'ausbeute_menge'   => $bearbeiten?->ausbeuteMenge ?? '',
    'ausbeute_einheit' => $bearbeiten?->ausbeuteEinheit ?? '',
    'notiz'            => $bearbeiten?->notiz ?? '',
];

$quellen = [];
foreach ($artikel as $a) {
    $quellen[$a->name] = ['artikelId' => $a->id, 'zwischenproduktId' => null, 'einheit' => $a->gebindeEinheit];
}
foreach ($rezepte as $r) {
    if ((string) $r->id !== $formular['id']) {
        $quellen[$r->name . ' (Rezept)'] = ['artikelId' => null, 'zwischenproduktId' => $r->id, 'einheit' => $r->ausbeuteEinheit];
    }
}

$zeilen = [];
if ($eingabe !== null) {
    foreach ($eingabe['quelle'] as $i => $quelle) {
        $menge = $eingabe['menge'][$i] ?? '';
        if ($quelle === '' && $menge === '') {
            continue;
        }
        $zeilen[] = ['quelle' => $quelle, 'menge' => $menge, 'einheit' => $eingabe['einheit'][$i] ?? ''];
    }
} elseif ($bearbeiten !== null) {
    foreach ($bearbeiten->positionen as $p) {
        $label = '';
        foreach ($quellen as $name => $q) {
            if ($q['artikelId'] === $p->artikelId && $q['zwischenproduktId'] === $p->zwischenproduktId) {
                $label = $name;
                break;
            }
        }
        $zeilen[] = ['quelle' => $label, 'menge' => $p->menge, 'einheit' => $p->einheit];
    }
}
for ($i = 0; $i < 5; $i++) {
    $zeilen[] = ['quelle' => '', 'menge' => '', 'einheit' => ''];
}

ob_start();
?>
<h2>Rezepte</h2>

<?php if (!empty($meldung)): ?><div class="meldung"><?= View::e($meldung) ?></div><?php endif; ?>
<?php if (!empty($fehler)): ?><div class="fehler"><?= View::e($fehler) ?></div><?php endif; ?>

<form class="karte" method="post" action="/rezepte">
  <?= Csrf::field() ?>
  <input type="hidden" name="aktion" value="speichern">
  <input type="hidden" name="id" value="<?= View::e($formular['id']) ?>">
  <div class="zeile">
    <div>
      <label>Name</label>
      <input name="name" value="<?= View::e($formular['name']) ?>" required>
    </div>
    <div>
      <label>Ausbeute-Menge</label>
      <input name="ausbeute_menge" value="<?= View::e($formular['ausbeute_menge']) ?>" required>
    </div>
    <div>
      <label>Ausbeute-Einheit</label>
      <select name="ausbeute_einheit">
        <?php foreach ($einheitenListe as $e): ?>
          <option value="<?= View::e($e) ?>" <?= $formular['ausbeute_einheit'] === $e ? 'selected' : '' ?>><?= View::e($e) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <label>Notiz</label>
  <input name="notiz" value="<?= View::e($formular['notiz']) ?>">

  <h3>Zutaten</h3>
  <table>
    <thead><tr><th>Zutat</th><th>Menge</th><th>Einheit</th></tr></thead>
    <tbody>
    <?php foreach ($zeilen as $zeile): ?>
      <tr>
        <td>
          <select name="quelle[]" class="quelle-select">
            <option value=""></option>
            <?php foreach ($quellen as $name => $q): ?>
              <option value="<?= View::e($name) ?>" data-einheit="<?= View::e($q['einheit']) ?>" <?= (string) $zeile['quelle'] === (string) $name ? 'selected' : '' ?>><?= View::e($name) ?></option>
            <?php endforeach; ?>
          </select>
        </td>
        <td><input name="menge[]" value="<?= View::e($zeile['menge']) ?>"></td>
        <td>
          <select name="einheit[]" class="einheit-select">
            <?php foreach ($einheitenListe as $e): ?>
              <option value="<?= View::e($e) ?>" <?= $zeile['einheit'] === $e ? 'selected' : '' ?>><?= View::e($e) ?></option>
            <?php endforeach; ?>
          </select>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <button class="primar" type="submit">Speichern</button>
  <?php if ($formular['id'] !== ''): ?><a href="/rezepte">Abbrechen</a><?php endif; ?>
</form>

<table>
  <thead>
    <tr><th>Name</th><th>Ausbeute</th><th>Zutaten</th><th>Chargenkosten</th><th>Kosten je Einheit</th><th>Notiz</th><th></th></tr>
  </thead>
  <tbody>
  <?php foreach ($kalkulationen as $k): ?>
    <tr>
      <td><?= View::e($k->rezept->name) ?></td>
      <td><?= View::e(Anzeige::zahl($k->rezept->ausbeuteMenge) . ' ' . $k->rezept->ausbeuteEinheit) ?></td>
      <td><?= count($k->rezept->positionen) ?></td>
      <td><?= View::e(Anzeige::euro($k->chargenkosten)) ?></td>
      <td><?= View::e(Anzeige::preisText($k->preisProBasiseinheit, $k->rezept->ausbeuteEinheit)) ?></td>
      <td><?= View::e($k->rezept->notiz) ?></td>
      <td>
        <a href="/rezepte?bearbeiten=<?= (int) $k->rezept->id ?>">Bearbeiten</a>
        <form method="post" action="/rezepte" style="display:inline">
          <?= Csrf::field() ?>
          <input type="hidden" name="aktion" value="duplizieren">
          <input type="hidden" name="id" value="<?= (int) $k->rezept->id ?>">
          <button type="submit">Duplizieren</button>
        </form>
        <form method="post" action="/rezepte" style="display:inline">
          <?= Csrf::field() ?>
          <input type="hidden" name="aktion" value="loeschen">
          <input type="hidden" name="id" value="<?= (int) $k->rezept->id ?>">
          <button class="gefahr" type="submit">Löschen</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<script>
document.querySelectorAll('select.quelle-select').forEach(function (select) {
  select.addEventListener('change', function () {
    var row = select.closest('tr');
    var einheitSelect = row ? row.querySelector('select.einheit-select') : null;
    var option = select.options[select.selectedIndex];
    var einheit = option ? option.getAttribute('data-einheit') : null;
    if (einheitSelect && einheit) {
      einheitSelect.value = einheit;
    }
  });
});
</script>
<?php
$inhalt = ob_get_clean();
require __DIR__ . '/layout.php';