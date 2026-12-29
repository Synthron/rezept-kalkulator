# Herstellkosten-Kalkulator (PHP)

Web-Version des Herstellkosten-Kalkulators für Shared Hosting (kein Shell-Zugriff nötig).

## Voraussetzungen

- PHP 8.6
- Erweiterungen: `pdo_mysql`, `bcmath`, `mbstring`
- MariaDB 11.8 (Datenbank über das Hosting-Panel/phpMyAdmin)

## Installation auf dem Webserver

1. `config/config.php` anlegen (Vorlage: `config/config.example.php`) und die Zugangsdaten eintragen.
2. Dateien per FTP hochladen. Der Webroot muss auf `public/` zeigen. Falls der Hoster einen festen
   Webroot (z. B. `public_html`) hat, den Inhalt von `public/` dorthin legen und den Rest eine Ebene
   darüber.
3. Datenbank einrichten:
   - Entweder `public/install.php` einmal im Browser aufrufen (legt die Tabellen an, optional erster
     Benutzer), danach die Datei löschen.
   - Oder die SQL-Dateien aus `database/migrations/` in phpMyAdmin importieren.
4. App unter der Domain aufrufen und registrieren/anmelden.

## Lokale Entwicklung

- PHPUnit (nur lokal): `composer install` und `vendor/bin/phpunit`.
- SQLite-Daten importieren: `php database/import_sqlite.php <user_id>`.

## Struktur

Siehe `../todo.md` (Konvertierungsplan).