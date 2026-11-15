<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * GET /v1/health: tells load balancers and monitoring that the API is up.
 *
 * Single-action class: Slim gets it from the container and calls __invoke().
 * Checks for MySQL and Redis are added once the app uses them.
 */
final readonly class HealthAction
{
    public function __construct(
        private JsonResponseWriter $json,
    ) {}

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return $this->json->write($response, ['status' => 'ok']);
    }
}
