<?php

use App\Core\View;

?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Registrierung eingegangen – Herstellkosten-Kalkulator</title>
<style>
body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #1c2733; }
main { max-width: 420px; margin: 4rem auto; padding: 1rem; }
.meldung { background: #e6f4ea; border: 1px solid #b7dfc2; padding: .6rem .8rem; border-radius: 6px; }
</style>
</head>
<body>
<main>
  <h1>Registrierung eingegangen</h1>
  <div class="meldung">
    Vielen Dank. Ihr Account wurde angelegt, ist aber noch nicht freigeschaltet.
    Ein Administrator wird Ihre Registrierung prüfen und freischalten.
  </div>
  <p>Sie können sich erst nach der Freischaltung anmelden.</p>
  <p><a href="/login">Zur Anmeldung</a></p>
</main>
</body>
</html>
