<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\MovementRepository;
use App\Repository\RankingRepository;
use DomainException;

final class RankingService
{
    public function __construct(
        private readonly MovementRepository $movementRepository,
        private readonly RankingRepository $rankingRepository
    ) {
    }

    public function getMovementRanking(string $movementIdentifier): array
    {
        $movement = $this->movementRepository->findByIdentifier($movementIdentifier);

        if ($movement === null) {
            throw new DomainException('Movement not found.');
        }

        $ranking = $this->rankingRepository->getMovementRanking((int) $movement['id']);

        return [
            'movement' => [
                'id' => (int) $movement['id'],
                'name' => $movement['name'],
            ],
            'ranking' => array_map(
                static fn (array $row): array => [
                    'position' => (int) $row['ranking_position'],
                    'user' => $row['user_name'],
                    'personal_record' => (float) $row['personal_record'],
                    'personal_record_date' => $row['personal_record_date'],
                ],
                $ranking
            ),
        ];
    }
}
