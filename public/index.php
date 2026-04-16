<?php

declare(strict_types=1);

use App\Controller\MovementRankingController;
use App\Database\Connection;
use App\Http\JsonResponse;
use App\Repository\MovementRepository;
use App\Repository\RankingRepository;
use App\Service\RankingService;

header('Content-Type: application/json; charset=utf-8');

require dirname(__DIR__) . '/src/bootstrap.php';

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

    if ($method !== 'GET') {
        JsonResponse::send(['error' => 'Method Not Allowed'], 405);
    }

    $movementIdentifier = null;

    if (preg_match('#^/api/movements/(.+)/ranking$#', $uri, $matches) === 1) {
        $movementIdentifier = urldecode($matches[1]);
    } elseif ($uri === '/api/ranking') {
        $movementIdentifier = $_GET['movement'] ?? null;
    }

    if ($movementIdentifier === null || trim((string) $movementIdentifier) === '') {
        JsonResponse::send([
            'error' => 'Missing required movement parameter. Use /api/movements/{id-or-name}/ranking or /api/ranking?movement={id-or-name}'
        ], 400);
    }

    $pdo = Connection::makeFromEnvironment();
    $movementRepository = new MovementRepository($pdo);
    $rankingRepository = new RankingRepository($pdo);
    $rankingService = new RankingService($movementRepository, $rankingRepository);
    $controller = new MovementRankingController($rankingService);

    $controller->show((string) $movementIdentifier);
} catch (Throwable $exception) {
    $payload = ['error' => 'Internal Server Error'];

    if (($_ENV['APP_DEBUG'] ?? 'false') === 'true') {
        $payload['message'] = $exception->getMessage();
    }

    JsonResponse::send($payload, 500);
}
