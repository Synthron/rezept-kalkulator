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

    public function create(string $email, string $passwordHash): int
    {
        $stmt = Database::pdo()->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)');
        $stmt->execute([$email, $passwordHash]);
        return (int) Database::pdo()->lastInsertId();
    }
}