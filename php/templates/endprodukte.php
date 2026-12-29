<?php

use App\Core\Csrf;
use App\Core\View;
use App\Domain\Anzeige;
use App\Domain\Einheiten;
use App\Domain\Gruppe;
use App\Domain\Kategorie;

$titel = 'Endprodukte';
$aktiv = 'endprodukte';
$einheitenListe = Einheiten::EINHEITEN_LISTE;

$verpackungsOptionen = [];
foreach ($artikel as $a) {
    if ($a->kategorie === Kategorie::VERPACKUNG && Einheiten::gruppe($a->gebindeEinheit) === Gruppe::STUECK) {
        $verpackungsOptionen[$a->id] = $a->name;
    }
}

// Formularwerte: fehlgeschlagene Eingabe hat Vorrang vor dem zu bearbeitenden Endprodukt.
$formular = $eingabe ?? [
    'id'                 => (string) ($bearbeiten?->id ?? ''),
    'name'               => $bearbeiten?->name ?? '',
    'rezept_id'          => (string) ($bearbeiten?->rezeptId ?? ''),
    'fuellmenge'         => $bearbeiten?->fuellmenge ?? '',
    'fuellmenge_einheit' => $bearbeiten?->fuellmengeEinheit ?? '',
];

$verpackungsZeilen = [];
if ($eingabe !== null) {
    foreach ($eingabe['verpackung_artikel'] as $i => $artikelId) {
        $anzahl = $eingabe['verpackung_anzahl'][$i] ?? '';
        if ((int) $artikelId === 0 && $anzahl === '') {
            continue;
        }
        $verpackungsZeilen[] = ['artikelId' => (int) $artikelId, 'anzahl' => $anzahl];
    }
} elseif ($bearbeiten !== null) {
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
  <input type="hidden" name="id" value="<?= View::e($formular['id']) ?>">
  <div class="zeile">
    <div>
      <label>Name</label>
      <input name="name" value="<?= View::e($formular['name']) ?>" required>
    </div>
    <div>
      <label>Rezept</label>
      <select name="rezept_id" class="rezept-select" required>
        <option value=""></option>
        <?php foreach ($rezepte as $r): ?>
          <option value="<?= (int) $r->id ?>" data-einheit="<?= View::e($r->ausbeuteEinheit) ?>" <?= $formular['rezept_id'] === (string) $r->id ? 'selected' : '' ?>><?= View::e($r->name) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label>Füllmenge</label>
      <input name="fuellmenge" value="<?= View::e($formular['fuellmenge']) ?>" required>
    </div>
    <div>
      <label>Einheit</label>
      <select name="fuellmenge_einheit" class="fuellmenge-einheit-select">
        <?php foreach ($einheitenListe as $e): ?>
          <option value="<?= View::e($e) ?>" <?= $formular['fuellmenge_einheit'] === $e ? 'selected' : '' ?>><?= View::e($e) ?></option>
        <?php endforeach; ?>
      </select>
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
  <?php if ($formular['id'] !== ''): ?><a href="/endprodukte">Abbrechen</a><?php endif; ?>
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
      <td><?= View::e(Anzeige::zahl($k->endprodukt->fuellmenge) . ' ' . $k->endprodukt->fuellmengeEinheit) ?></td>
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

<script>
var rezeptSelect = document.querySelector('select.rezept-select');
var einheitSelect = document.querySelector('select.fuellmenge-einheit-select');
if (rezeptSelect && einheitSelect) {
  rezeptSelect.addEventListener('change', function () {
    var option = rezeptSelect.options[rezeptSelect.selectedIndex];
    var einheit = option ? option.getAttribute('data-einheit') : null;
    if (einheit) {
      einheitSelect.value = einheit;
    }
  });
}
</script>
<?php
$inhalt = ob_get_clean();
require __DIR__ . '/layout.php';