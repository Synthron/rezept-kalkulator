<?php

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= View::e($titel ?? '') ?> – Herstellkosten-Kalkulator</title>
<style>
:root { --rand: #eef2f7; --linie: #d7dee8; --akzent: #1f6feb; }
* { box-sizing: border-box; }
body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #1c2733; }
.layout { display: flex; min-height: 100vh; }
.sidebar { width: 220px; background: var(--rand); border-right: 1px solid var(--linie); padding: 1rem; }
.sidebar h1 { font-size: 1rem; margin: 0 0 1rem; }
.sidebar a { display: block; padding: .45rem .6rem; margin-bottom: .25rem; border-radius: 6px; color: inherit; text-decoration: none; }
.sidebar a.aktiv { background: var(--akzent); color: #fff; }
.sidebar form { margin-top: 1rem; }
.inhalt { flex: 1; padding: 1.5rem; max-width: 1100px; }
table { border-collapse: collapse; width: 100%; margin: .5rem 0 1.5rem; }
th, td { border: 1px solid var(--linie); padding: .4rem .55rem; text-align: left; vertical-align: top; }
th { background: var(--rand); }
.meldung { background: #e6f4ea; border: 1px solid #b7dfc2; padding: .6rem .8rem; border-radius: 6px; margin-bottom: 1rem; }
.fehler { background: #fdecea; border: 1px solid #f5c6c0; padding: .6rem .8rem; border-radius: 6px; margin-bottom: 1rem; }
form.karte { background: var(--rand); border: 1px solid var(--linie); border-radius: 8px; padding: 1rem; margin-bottom: 1.5rem; }
form.karte label { display: block; margin: .5rem 0 .15rem; font-weight: 600; }
form.karte input, form.karte select, form.karte textarea { width: 100%; padding: .4rem .5rem; border: 1px solid var(--linie); border-radius: 6px; }
form.karte .zeile { display: flex; gap: .75rem; }
form.karte .zeile > div { flex: 1; }
button { padding: .45rem .8rem; border: 1px solid var(--linie); border-radius: 6px; background: #fff; cursor: pointer; }
button.primar { background: var(--akzent); border-color: var(--akzent); color: #fff; }
button.gefahr { color: #b3261e; }
</style>
</head>
<body>
<div class="layout">
  <nav class="sidebar">
    <h1>Herstellkosten-Kalkulator</h1>
    <?php if (Auth::check()): ?>
      <?php
      $punkte = [
          'uebersicht'        => ['/', 'Übersicht'],
          'einkaufsartikel'   => ['/einkaufsartikel', 'Einkaufsartikel'],
          'rezepte'           => ['/rezepte', 'Rezepte'],
          'endprodukte'       => ['/endprodukte', 'Endprodukte'],
          'einkaufsliste'     => ['/einkaufsliste', 'Einkaufsliste'],
          'import-export'     => ['/import-export', 'Import / Export'],
      ];
      foreach ($punkte as $schluessel => [$url, $label]): ?>
        <a href="<?= View::e($url) ?>" class="<?= ($aktiv ?? '') === $schluessel ? 'aktiv' : '' ?>"><?= View::e($label) ?></a>
      <?php endforeach; ?>
      <?php if (Auth::isAdmin()): ?>
        <a href="/admin" class="<?= ($aktiv ?? '') === 'admin' ? 'aktiv' : '' ?>">Registrierungen</a>
      <?php endif; ?>
      <form method="post" action="/logout">
        <?= Csrf::field() ?>
        <button type="submit">Abmelden</button>
      </form>
    <?php endif; ?>
  </nav>
  <main class="inhalt">
    <?= $inhalt ?? '' ?>
  </main>
</div>
</body>
</html>