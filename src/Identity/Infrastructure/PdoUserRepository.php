<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure;

use PDO;

/**
 * Only used by the Kernel to check that the X-User-Id belongs to a real user.
 * No interface yet: there is no business logic that depends on it.
 */
final class PdoUserRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function exists(int $userId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM users WHERE id = ?');
        $stmt->execute([$userId]);

        return $stmt->fetchColumn() !== false;
    }
}
