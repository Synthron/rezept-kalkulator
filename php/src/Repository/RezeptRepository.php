<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\ReferenzFehler;
use App\Domain\Rezept;
use PDO;

final class RezeptRepository extends Repository
{
    /** @return list<Rezept> */
    public function alle(int $userId): array
    {
        return $this->ladeRezepte($userId);
    }

    public function findeIdNachName(string $name, int $userId): ?int
    {
        return $this->sucheIdNachName('rezept', $name, $userId);
    }

    public function finde(int $id, int $userId): ?Rezept
    {
        foreach ($this->ladeRezepte($userId) as $rezept) {
            if ($rezept->id === $id) {
                return $rezept;
            }
        }
        return null;
    }

    public function speichere(Rezept $rezept, int $userId): Rezept
    {
        $pdo = $this->pdo();
        $pdo->beginTransaction();
        try {
            $id = $this->schreibe($pdo, $rezept, $userId);
            $this->pruefeKonsistenz($userId);
            $pdo->commit();
        } catch (\Throwable $fehler) {
            $pdo->rollBack();
            throw $this->uebersetzeFehler($fehler);
        }

        return new Rezept(
            $id,
            $rezept->name,
            $rezept->ausbeuteMenge,
            $rezept->ausbeuteEinheit,
            $rezept->positionen,
            $rezept->notiz,
        );
    }

    public function dupliziere(int $rezeptId, int $userId): Rezept
    {
        $pdo = $this->pdo();
        $pdo->beginTransaction();
        try {
            $rezepte = $this->ladeRezepte($userId);
            $original = null;
            foreach ($rezepte as $rezept) {
                if ($rezept->id === $rezeptId) {
                    $original = $rezept;
                    break;
                }
            }
            if ($original === null) {
                throw new ReferenzFehler("Rezept (ID $rezeptId) nicht gefunden.");
            }

            $vergeben = [];
            foreach ($rezepte as $rezept) {
                $vergeben[mb_strtolower($rezept->name)] = true;
            }
            $nummer = 1;
            $name = $original->name . ' (Kopie)';
            while (isset($vergeben[mb_strtolower($name)])) {
                $nummer++;
                $name = $original->name . " (Kopie $nummer)";
            }

            $kopie = new Rezept(
                null,
                $name,
                $original->ausbeuteMenge,
                $original->ausbeuteEinheit,
                $original->positionen,
                $original->notiz,
            );
            $id = $this->schreibe($pdo, $kopie, $userId);
            $pdo->commit();
        } catch (\Throwable $fehler) {
            $pdo->rollBack();
            throw $this->uebersetzeFehler($fehler);
        }

        return new Rezept(
            $id,
            $name,
            $original->ausbeuteMenge,
            $original->ausbeuteEinheit,
            $original->positionen,
            $original->notiz,
        );
    }

    /** @return list<string> */
    public function verwendungen(int $id, int $userId): array
    {
        $pdo = $this->pdo();
        $rezepte = $pdo->prepare(
            'SELECT DISTINCT r.name FROM rezept_position p JOIN rezept r ON r.id = p.rezept_id
             WHERE p.zwischenprodukt_id = ? AND r.user_id = ? ORDER BY r.name'
        );
        $rezepte->execute([$id, $userId]);
        $endprodukte = $pdo->prepare('SELECT name FROM endprodukt WHERE rezept_id = ? AND user_id = ? ORDER BY name');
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
        $stmt = $this->pdo()->prepare('DELETE FROM rezept WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        if ($stmt->rowCount() === 0) {
            throw new ReferenzFehler("Rezept (ID $id) nicht gefunden.");
        }
    }

    public function schreibe(PDO $pdo, Rezept $rezept, int $userId): int
    {
        if ($rezept->id === null) {
            $stmt = $pdo->prepare(
                'INSERT INTO rezept (user_id, name, ausbeute_menge, ausbeute_einheit, notiz) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$userId, $rezept->name, $rezept->ausbeuteMenge, $rezept->ausbeuteEinheit, $rezept->notiz]);
            $id = (int) $pdo->lastInsertId();
        } else {
            $id = $rezept->id;
            $stmt = $pdo->prepare(
                'UPDATE rezept SET name = ?, ausbeute_menge = ?, ausbeute_einheit = ?, notiz = ?
                 WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([$rezept->name, $rezept->ausbeuteMenge, $rezept->ausbeuteEinheit, $rezept->notiz, $id, $userId]);
            if ($stmt->rowCount() === 0) {
                throw new ReferenzFehler("Rezept (ID $id) nicht gefunden.");
            }
            $pdo->prepare('DELETE FROM rezept_position WHERE rezept_id = ?')->execute([$id]);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO rezept_position (rezept_id, reihenfolge, artikel_id, zwischenprodukt_id, menge, einheit)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        foreach ($rezept->positionen as $i => $position) {
            $stmt->execute([
                $id,
                $i,
                $position->artikelId,
                $position->zwischenproduktId,
                $position->menge,
                $position->einheit,
            ]);
        }
        return $id;
    }
}