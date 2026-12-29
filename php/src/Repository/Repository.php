<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;
use App\Domain\Artikel;
use App\Domain\Endprodukt;
use App\Domain\Kalkulator;
use App\Domain\ReferenzFehler;
use App\Domain\Rezept;
use App\Domain\RezeptPosition;
use App\Domain\VerpackungsPosition;
use PDO;

class DoppelterNameFehler extends \RuntimeException
{
}

class InVerwendungFehler extends \RuntimeException
{
}

abstract class Repository
{
    protected function pdo(): PDO
    {
        return Database::pdo();
    }

    /** @return list<Artikel> */
    protected function ladeArtikel(int $userId): array
    {
        $stmt = $this->pdo()->prepare('SELECT * FROM artikel WHERE user_id = ? ORDER BY name');
        $stmt->execute([$userId]);
        $ergebnis = [];
        foreach ($stmt->fetchAll() as $z) {
            $ergebnis[] = new Artikel(
                (int) $z['id'],
                $z['name'],
                $z['kategorie'],
                $z['gebinde_menge'],
                $z['gebinde_einheit'],
                $z['gebinde_preis'],
                $z['lieferant'],
                $z['notiz'],
            );
        }
        return $ergebnis;
    }

    /** @return list<Rezept> */
    protected function ladeRezepte(int $userId): array
    {
        $positionen = [];
        $stmt = $this->pdo()->prepare(
            'SELECT p.* FROM rezept_position p JOIN rezept r ON r.id = p.rezept_id
             WHERE r.user_id = ? ORDER BY p.rezept_id, p.reihenfolge'
        );
        $stmt->execute([$userId]);
        foreach ($stmt->fetchAll() as $z) {
            $positionen[(int) $z['rezept_id']][] = new RezeptPosition(
                $z['menge'],
                $z['einheit'],
                $z['artikel_id'] !== null ? (int) $z['artikel_id'] : null,
                $z['zwischenprodukt_id'] !== null ? (int) $z['zwischenprodukt_id'] : null,
            );
        }

        $stmt = $this->pdo()->prepare('SELECT * FROM rezept WHERE user_id = ? ORDER BY name');
        $stmt->execute([$userId]);
        $ergebnis = [];
        foreach ($stmt->fetchAll() as $z) {
            $id = (int) $z['id'];
            $ergebnis[] = new Rezept(
                $id,
                $z['name'],
                $z['ausbeute_menge'],
                $z['ausbeute_einheit'],
                $positionen[$id] ?? [],
                $z['notiz'],
            );
        }
        return $ergebnis;
    }

    /** @return list<Endprodukt> */
    protected function ladeEndprodukte(int $userId): array
    {
        $verpackung = [];
        $stmt = $this->pdo()->prepare(
            'SELECT v.* FROM endprodukt_verpackung v JOIN endprodukt e ON e.id = v.endprodukt_id
             WHERE e.user_id = ? ORDER BY v.endprodukt_id, v.reihenfolge'
        );
        $stmt->execute([$userId]);
        foreach ($stmt->fetchAll() as $z) {
            $verpackung[(int) $z['endprodukt_id']][] = new VerpackungsPosition((int) $z['artikel_id'], $z['anzahl']);
        }

        $stmt = $this->pdo()->prepare('SELECT * FROM endprodukt WHERE user_id = ? ORDER BY name');
        $stmt->execute([$userId]);
        $ergebnis = [];
        foreach ($stmt->fetchAll() as $z) {
            $id = (int) $z['id'];
            $ergebnis[] = new Endprodukt(
                $id,
                $z['name'],
                (int) $z['rezept_id'],
                $z['fuellmenge'],
                $z['fuellmenge_einheit'],
                $verpackung[$id] ?? [],
            );
        }
        return $ergebnis;
    }

    /**
     * Sucht per Datenbankvergleich, damit dieselben Namen als gleich gelten wie beim
     * UNIQUE-Index (Kollation ignoriert Groß-/Kleinschreibung und Akzente).
     */
    protected function sucheIdNachName(string $tabelle, string $name, int $userId): ?int
    {
        $stmt = $this->pdo()->prepare("SELECT id FROM $tabelle WHERE user_id = ? AND name = ?");
        $stmt->execute([$userId, $name]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function pruefeKonsistenz(int $userId): void
    {
        $rezepte = $this->ladeRezepte($userId);
        $kalkulator = new Kalkulator($this->ladeArtikel($userId), $rezepte);
        foreach ($rezepte as $rezept) {
            $kalkulator->rezept($rezept->id);
        }
        foreach ($this->ladeEndprodukte($userId) as $endprodukt) {
            $kalkulator->endprodukt($endprodukt);
        }
    }

    protected function uebersetzeFehler(\Throwable $fehler): \Throwable
    {
        if ($fehler instanceof \PDOException) {
            $meldung = $fehler->getMessage();
            if (str_contains($meldung, 'Duplicate entry') || str_contains($meldung, '1062')) {
                return new DoppelterNameFehler('Dieser Name ist bereits vergeben.');
            }
            if (str_contains($meldung, '1451') || str_contains($meldung, '1452')) {
                return new ReferenzFehler('Verweis auf einen nicht vorhandenen Artikel oder ein Rezept.');
            }
        }
        return $fehler;
    }
}