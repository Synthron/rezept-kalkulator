<?php

declare(strict_types=1);

require __DIR__ . '/../src/autoload.php';

use App\Core\Database;

$meldung = null;
$fehler = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = Database::pdo();
        $sqlDateien = [
            __DIR__ . '/../database/migrations/001_create_users.sql',
            __DIR__ . '/../database/migrations/002_create_domain_tables.sql',
            __DIR__ . '/../database/migrations/003_add_username_status.sql',
        ];
        foreach ($sqlDateien as $datei) {
            $inhalt = (string) file_get_contents($datei);
            foreach (array_filter(array_map('trim', explode(';', $inhalt))) as $anweisung) {
                $pdo->exec($anweisung);
            }
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $passwort = (string) ($_POST['password'] ?? '');
        if ($username !== '' && $email !== '' && $passwort !== '') {
            $stmt = $pdo->prepare(
                'INSERT INTO users (username, email, password_hash, status, is_admin) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$username, $email, password_hash($passwort, PASSWORD_DEFAULT), 'active', 1]);
        }

        $meldung = 'Datenbank eingerichtet. Bitte install.php jetzt vom Server löschen.';
    } catch (\Throwable $e) {
        $fehler = $e->getMessage();
    }
}
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Installation – Herstellkosten-Kalkulator</title>
<style>
body { font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #1c2733; }
main { max-width: 480px; margin: 4rem auto; padding: 1rem; }
label { display: block; margin: .75rem 0 .2rem; font-weight: 600; }
input { width: 100%; padding: .45rem .5rem; border: 1px solid #d7dee8; border-radius: 6px; }
button { margin-top: 1rem; padding: .5rem .9rem; background: #1f6feb; color: #fff; border: 0; border-radius: 6px; cursor: pointer; }
.meldung { background: #e6f4ea; border: 1px solid #b7dfc2; padding: .6rem .8rem; border-radius: 6px; }
.fehler { background: #fdecea; border: 1px solid #f5c6c0; padding: .6rem .8rem; border-radius: 6px; }
</style>
</head>
<body>
<main>
  <h1>Installation</h1>
  <?php if ($meldung !== null): ?><div class="meldung"><?= htmlspecialchars($meldung, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
  <?php if ($fehler !== null): ?><div class="fehler"><?= htmlspecialchars($fehler, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
  <p>Legt die Tabellen an und erstellt optional den ersten Benutzer (Admin).</p>
  <form method="post">
    <label>Benutzername (erster Benutzer/Admin, optional)</label>
    <input type="text" name="username">
    <label>E-Mail (erster Benutzer/Admin, optional)</label>
    <input type="email" name="email">
    <label>Passwort (optional)</label>
    <input type="password" name="password">
    <button type="submit">Installieren</button>
  </form>
</main>
</body>
</html>