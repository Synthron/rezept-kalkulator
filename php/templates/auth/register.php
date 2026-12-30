<?php

use App\Core\Csrf;
use App\Core\View;

?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Registrieren – Herstellkosten-Kalkulator</title>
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
  <h1>Registrieren</h1>
  <?php if (!empty($fehler)): ?><div class="fehler"><?= View::e($fehler) ?></div><?php endif; ?>
  <form method="post" action="/register">
    <?= Csrf::field() ?>
    <label>Benutzername (3–30 Zeichen, Buchstaben, Zahlen, _ und -)</label>
    <input type="text" name="username" value="<?= View::e($username ?? '') ?>" required>
    <label>E-Mail</label>
    <input type="email" name="email" value="<?= View::e($email ?? '') ?>" required>
    <label>Passwort (mindestens 8 Zeichen)</label>
    <input type="password" name="password" required>
    <label>Passwort wiederholen</label>
    <input type="password" name="password2" required>
    <button type="submit">Registrieren</button>
  </form>
  <p><a href="/login">Bereits registriert? Anmelden</a></p>
</main>
</body>
</html>