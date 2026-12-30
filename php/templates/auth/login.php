<?php

use App\Core\Csrf;
use App\Core\View;

?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Anmelden – Herstellkosten-Kalkulator</title>
<style>
body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #1c2733; }
main { max-width: 420px; margin: 4rem auto; padding: 1rem; }
label { display: block; margin: .75rem 0 .2rem; font-weight: 600; }
input { width: 100%; padding: .45rem .5rem; border: 1px solid #d7dee8; border-radius: 6px; }
button { margin-top: 1rem; padding: .5rem .9rem; background: #1f6feb; color: #fff; border: 0; border-radius: 6px; cursor: pointer; }
.fehler { background: #fdecea; border: 1px solid #f5c6c0; padding: .6rem .8rem; border-radius: 6px; }
</style>
</head>
<body>
<main>
  <h1>Anmelden</h1>
  <?php if (!empty($fehler)): ?><div class="fehler"><?= View::e($fehler) ?></div><?php endif; ?>
  <form method="post" action="/login">
    <?= Csrf::field() ?>
    <label>E-Mail oder Benutzername</label>
    <input type="text" name="login" value="<?= View::e($login ?? '') ?>" required>
    <label>Passwort</label>
    <input type="password" name="password" required>
    <button type="submit">Anmelden</button>
  </form>
  <p><a href="/register">Noch nicht registriert? Registrieren</a></p>
</main>
</body>
</html>