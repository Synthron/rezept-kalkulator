<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Database;

final class UserRepository
{
    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $zeile = $stmt->fetch();
        return $zeile ?: null;
    }

    /** @return array<string, mixed>|null */
    public function findByUsername(string $username): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $zeile = $stmt->fetch();
        return $zeile ?: null;
    }

    /**
     * Sucht per E-Mail oder Username. E-Mail hat Vorrang, falls ein Wert
     * theoretisch in beiden Spalten vorkommen sollte.
     *
     * @return array<string, mixed>|null
     */
    public function findByLogin(string $login): ?array
    {
        return $this->findByEmail($login) ?? $this->findByUsername($login);
    }

    public function create(string $username, string $email, string $passwordHash, string $status = 'pending'): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO users (username, email, password_hash, status) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$username, $email, $passwordHash, $status]);
        return (int) Database::pdo()->lastInsertId();
    }

    /** @return list<array<string, mixed>> */
    public function listPending(): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT * FROM users WHERE status = 'pending' ORDER BY created_at ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function setStatus(int $id, string $status): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET status = ? WHERE id = ?');
        $stmt->execute([$status, $id]);
    }

    public function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);
    }
}
