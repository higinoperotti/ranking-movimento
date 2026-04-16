<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class RankingRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function getMovementRanking(int $movementId): array
    {
        $sql = <<<'SQL'
        WITH best_records AS (
            SELECT
                pr.user_id,
                u.name AS user_name,
                pr.value AS personal_record,
                pr.date AS personal_record_date,
                ROW_NUMBER() OVER (
                    PARTITION BY pr.user_id
                    ORDER BY pr.value DESC, pr.date ASC, pr.id ASC
                ) AS row_number_per_user
            FROM personal_record pr
            INNER JOIN user u ON u.id = pr.user_id
            WHERE pr.movement_id = :movement_id
        )
        SELECT
            user_id,
            user_name,
            personal_record,
            personal_record_date,
            DENSE_RANK() OVER (ORDER BY personal_record DESC) AS ranking_position
        FROM best_records
        WHERE row_number_per_user = 1
        ORDER BY personal_record DESC, personal_record_date ASC, user_name ASC
        SQL;

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':movement_id', $movementId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }
}
