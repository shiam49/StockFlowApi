<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * GET /v1/health: tells load balancers and monitoring that the API is up.
 *
 * Single-action class: Slim gets it from the container and calls __invoke().
 * Checks for MySQL and Redis are added once the app uses them.
 */
final class HealthAction
{
    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $response->getBody()->write(json_encode(['status' => 'ok'], JSON_THROW_ON_ERROR));

        return $response->withHeader('Content-Type', 'application/json');
    }
}
