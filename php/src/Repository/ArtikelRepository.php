<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Artikel;
use App\Domain\ReferenzFehler;

final class ArtikelRepository extends Repository
{
    /** @return list<Artikel> */
    public function alle(int $userId): array
    {
        return $this->ladeArtikel($userId);
    }

    public function findeIdNachName(string $name, int $userId): ?int
    {
        return $this->sucheIdNachName('artikel', $name, $userId);
    }

    public function finde(int $id, int $userId): ?Artikel
    {
        foreach ($this->ladeArtikel($userId) as $artikel) {
            if ($artikel->id === $id) {
                return $artikel;
            }
        }
        return null;
    }

    public function schreibe(Artikel $artikel, int $userId): int
    {
        $pdo = $this->pdo();
        if ($artikel->id === null) {
            $stmt = $pdo->prepare(
                'INSERT INTO artikel (user_id, name, kategorie, gebinde_menge, gebinde_einheit, gebinde_preis, lieferant, notiz)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId,
                $artikel->name,
                $artikel->kategorie->value,
                $artikel->gebindeMenge,
                $artikel->gebindeEinheit,
                $artikel->gebindePreis,
                $artikel->lieferant,
                $artikel->notiz,
            ]);
            return (int) $pdo->lastInsertId();
        }

        $id = $artikel->id;
        $stmt = $pdo->prepare(
            'UPDATE artikel SET name = ?, kategorie = ?, gebinde_menge = ?, gebinde_einheit = ?,
             gebinde_preis = ?, lieferant = ?, notiz = ? WHERE id = ? AND user_id = ?'
        );
        $stmt->execute([
            $artikel->name,
            $artikel->kategorie->value,
            $artikel->gebindeMenge,
            $artikel->gebindeEinheit,
            $artikel->gebindePreis,
            $artikel->lieferant,
            $artikel->notiz,
            $id,
            $userId,
        ]);
        if ($stmt->rowCount() === 0) {
            throw new ReferenzFehler("Artikel (ID $id) nicht gefunden.");
        }
        return $id;
    }

    public function speichere(Artikel $artikel, int $userId): Artikel
    {
        $pdo = $this->pdo();
        $pdo->beginTransaction();
        try {
            $id = $this->schreibe($artikel, $userId);
            $this->pruefeKonsistenz($userId);
            $pdo->commit();
        } catch (\Throwable $fehler) {
            $pdo->rollBack();
            throw $this->uebersetzeFehler($fehler);
        }

        return new Artikel(
            $id,
            $artikel->name,
            $artikel->kategorie,
            $artikel->gebindeMenge,
            $artikel->gebindeEinheit,
            $artikel->gebindePreis,
            $artikel->lieferant,
            $artikel->notiz,
        );
    }

    /** @return list<string> */
    public function verwendungen(int $id, int $userId): array
    {
        $pdo = $this->pdo();
        $rezepte = $pdo->prepare(
            'SELECT DISTINCT r.name FROM rezept_position p JOIN rezept r ON r.id = p.rezept_id
             WHERE p.artikel_id = ? AND r.user_id = ? ORDER BY r.name'
        );
        $rezepte->execute([$id, $userId]);
        $endprodukte = $pdo->prepare(
            'SELECT DISTINCT e.name FROM endprodukt_verpackung v JOIN endprodukt e ON e.id = v.endprodukt_id
             WHERE v.artikel_id = ? AND e.user_id = ? ORDER BY e.name'
        );
        $endprodukte->execute([$id, $userId]);

        $ergebnis = [];
        foreach ($rezepte->fetchAll() as $z) {
            $ergebnis[] = "Rezept '{$z['name']}'";
        }
        foreach ($endprodukte->fetchAll() as $z) {
            $ergebnis[] = "Endprodukt '{$z['name']}'";
        }
        return $ergebnis;
    }

    public function loesche(int $id, int $userId): void
    {
        $verwendungen = $this->verwendungen($id, $userId);
        if ($verwendungen !== []) {
            throw new InVerwendungFehler(
                'Kann nicht gelöscht werden, wird noch verwendet in: ' . implode(', ', $verwendungen)
            );
        }
        $stmt = $this->pdo()->prepare('DELETE FROM artikel WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        if ($stmt->rowCount() === 0) {
            throw new ReferenzFehler("Artikel (ID $id) nicht gefunden.");
        }
    }
}