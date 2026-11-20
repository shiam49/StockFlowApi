<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Health\HealthCheck;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * GET /v1/health: tells load balancers and monitoring whether the API and
 * the services it needs are up.
 *
 * 200 when every check passes, 503 Service Unavailable when one fails,
 * so a load balancer stops sending traffic to this instance.
 * The checks are wired in config/definitions.php.
 */
final readonly class HealthAction
{
    /**
     * @param array<string, HealthCheck> $checks keyed by the name shown in the response, e.g. "database"
     */
    public function __construct(
        private JsonResponseWriter $json,
        private array $checks,
    ) {}

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $results = [];
        $healthy = true;

        foreach ($this->checks as $name => $check) {
            $passed = $check->isHealthy();
            $results[$name] = $passed ? 'ok' : 'fail';
            $healthy = $healthy && $passed;
        }

        return $this->json->write(
            $response,
            ['status' => $healthy ? 'ok' : 'fail', 'checks' => $results],
            $healthy ? 200 : 503,
        );
    }
}
