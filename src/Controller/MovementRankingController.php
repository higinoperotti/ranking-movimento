<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\JsonResponse;
use App\Service\RankingService;
use DomainException;

final class MovementRankingController
{
    public function __construct(private readonly RankingService $rankingService)
    {
    }

    public function show(string $movementIdentifier): never
    {
        try {
            $response = $this->rankingService->getMovementRanking($movementIdentifier);
            JsonResponse::send($response, 200);
        } catch (DomainException $exception) {
            JsonResponse::send(['error' => $exception->getMessage()], 404);
        }
    }
}
