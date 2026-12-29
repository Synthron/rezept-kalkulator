<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Endprodukt;
use App\Domain\ReferenzFehler;

final class EndproduktRepository extends Repository
{
    /** @return list<Endprodukt> */
    public function alle(int $userId): array
    {
        return $this->ladeEndprodukte($userId);
    }

    public function finde(int $id, int $userId): ?Endprodukt
    {
        foreach ($this->ladeEndprodukte($userId) as $endprodukt) {
            if ($endprodukt->id === $id) {
                return $endprodukt;
            }
        }
        return null;
    }

    public function speichere(Endprodukt $endprodukt, int $userId): Endprodukt
    {
        $pdo = $this->pdo();
        $pdo->beginTransaction();
        try {
            if ($endprodukt->id === null) {
                $stmt = $pdo->prepare(
                    'INSERT INTO endprodukt (user_id, name, rezept_id, fuellmenge, fuellmenge_einheit) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$userId, $endprodukt->name, $endprodukt->rezeptId, $endprodukt->fuellmenge, $endprodukt->fuellmengeEinheit]);
                $id = (int) $pdo->lastInsertId();
            } else {
                $id = $endprodukt->id;
                $stmt = $pdo->prepare(
                    'UPDATE endprodukt SET name = ?, rezept_id = ?, fuellmenge = ?, fuellmenge_einheit = ? WHERE id = ? AND user_id = ?'
                );
                $stmt->execute([$endprodukt->name, $endprodukt->rezeptId, $endprodukt->fuellmenge, $endprodukt->fuellmengeEinheit, $id, $userId]);
                if ($stmt->rowCount() === 0) {
                    throw new ReferenzFehler("Endprodukt (ID $id) nicht gefunden.");
                }
                $pdo->prepare('DELETE FROM endprodukt_verpackung WHERE endprodukt_id = ?')->execute([$id]);
            }

            $stmt = $pdo->prepare(
                'INSERT INTO endprodukt_verpackung (endprodukt_id, reihenfolge, artikel_id, anzahl) VALUES (?, ?, ?, ?)'
            );
            foreach ($endprodukt->verpackung as $i => $position) {
                $stmt->execute([$id, $i, $position->artikelId, $position->anzahl]);
            }

            $this->pruefeKonsistenz($userId);
            $pdo->commit();
        } catch (\Throwable $fehler) {
            $pdo->rollBack();
            throw $this->uebersetzeFehler($fehler);
        }

        return new Endprodukt(
            $id,
            $endprodukt->name,
            $endprodukt->rezeptId,
            $endprodukt->fuellmenge,
            $endprodukt->fuellmengeEinheit,
            $endprodukt->verpackung,
        );
    }

    public function loesche(int $id, int $userId): void
    {
        $stmt = $this->pdo()->prepare('DELETE FROM endprodukt WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        if ($stmt->rowCount() === 0) {
            throw new ReferenzFehler("Endprodukt (ID $id) nicht gefunden.");
        }
    }
}