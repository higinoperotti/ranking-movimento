<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class MovementRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findByIdentifier(string $identifier): ?array
    {
        if (ctype_digit($identifier)) {
            $statement = $this->pdo->prepare('SELECT id, name FROM movement WHERE id = :id LIMIT 1');
            $statement->bindValue(':id', (int) $identifier, PDO::PARAM_INT);
            $statement->execute();

            $movement = $statement->fetch();
            if ($movement !== false) {
                return $movement;
            }
        }

        $statement = $this->pdo->prepare('SELECT id, name FROM movement WHERE name = :name LIMIT 1');
        $statement->bindValue(':name', trim($identifier));
        $statement->execute();

        $movement = $statement->fetch();
        return $movement === false ? null : $movement;
    }
}
