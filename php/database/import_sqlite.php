<?php

declare(strict_types=1);

/**
 * Lokales Skript: überträgt daten/kalkulation.db (SQLite) in die MariaDB-Datenbank.
 * Aufruf: php database/import_sqlite.php <user_id>
 * Der Ziel-Benutzer (user_id) muss bereits existieren.
 */

require __DIR__ . '/../src/autoload.php';

use App\Core\Database;

if (PHP_SAPI !== 'cli') {
    exit("Nur auf der Kommandozeile ausführen.\n");
}

$userId = isset($argv[1]) ? (int) $argv[1] : 0;
if ($userId <= 0) {
    exit("Aufruf: php database/import_sqlite.php <user_id>\n");
}

$sqlitePfad = dirname(__DIR__, 2) . '/daten/kalkulation.db';
if (!is_file($sqlitePfad)) {
    exit("SQLite-Datei nicht gefunden: $sqlitePfad\n");
}

$sqlite = new PDO('sqlite:' . $sqlitePfad);
$sqlite->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$pdo = Database::pdo();
$pdo->beginTransaction();
try {
    $artikelIds = [];
    $stmt = $pdo->prepare(
        'INSERT INTO artikel (user_id, name, kategorie, gebinde_menge, gebinde_einheit, gebinde_preis, lieferant, notiz)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($sqlite->query('SELECT * FROM artikel ORDER BY id') as $z) {
        $stmt->execute([
            $userId,
            $z['name'],
            $z['kategorie'],
            $z['gebinde_menge'],
            $z['gebinde_einheit'],
            $z['gebinde_preis'],
            $z['lieferant'],
            $z['notiz'],
        ]);
        $artikelIds[(int) $z['id']] = (int) $pdo->lastInsertId();
    }

    $rezeptIds = [];
    $stmt = $pdo->prepare('INSERT INTO rezept (user_id, name, ausbeute_menge, ausbeute_einheit, notiz) VALUES (?, ?, ?, ?, ?)');
    foreach ($sqlite->query('SELECT * FROM rezept ORDER BY id') as $z) {
        $stmt->execute([$userId, $z['name'], $z['ausbeute_menge'], $z['ausbeute_einheit'], $z['notiz']]);
        $rezeptIds[(int) $z['id']] = (int) $pdo->lastInsertId();
    }

    $stmt = $pdo->prepare(
        'INSERT INTO rezept_position (rezept_id, reihenfolge, artikel_id, zwischenprodukt_id, menge, einheit)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    foreach ($sqlite->query('SELECT * FROM rezept_position ORDER BY rezept_id, reihenfolge') as $z) {
        $stmt->execute([
            $rezeptIds[(int) $z['rezept_id']],
            (int) $z['reihenfolge'],
            $z['artikel_id'] !== null ? $artikelIds[(int) $z['artikel_id']] : null,
            $z['zwischenprodukt_id'] !== null ? $rezeptIds[(int) $z['zwischenprodukt_id']] : null,
            $z['menge'],
            $z['einheit'],
        ]);
    }

    $endproduktIds = [];
    $stmt = $pdo->prepare('INSERT INTO endprodukt (user_id, name, rezept_id, fuellmenge, fuellmenge_einheit) VALUES (?, ?, ?, ?, ?)');
    foreach ($sqlite->query('SELECT * FROM endprodukt ORDER BY id') as $z) {
        $stmt->execute([$userId, $z['name'], $rezeptIds[(int) $z['rezept_id']], $z['fuellmenge_ml'], 'ml']);
        $endproduktIds[(int) $z['id']] = (int) $pdo->lastInsertId();
    }

    $stmt = $pdo->prepare('INSERT INTO endprodukt_verpackung (endprodukt_id, reihenfolge, artikel_id, anzahl) VALUES (?, ?, ?, ?)');
    foreach ($sqlite->query('SELECT * FROM endprodukt_verpackung ORDER BY endprodukt_id, reihenfolge') as $z) {
        $stmt->execute([
            $endproduktIds[(int) $z['endprodukt_id']],
            (int) $z['reihenfolge'],
            $artikelIds[(int) $z['artikel_id']],
            $z['anzahl'],
        ]);
    }

    $pdo->commit();
    echo "Import abgeschlossen.\n";
} catch (\Throwable $e) {
    $pdo->rollBack();
    exit("Fehler: " . $e->getMessage() . "\n");
}