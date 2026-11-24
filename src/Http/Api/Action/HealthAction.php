<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Health\HealthCheck;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * GET /v1/health: tells load balancers and monitoring whether the API and
 * the services it uses are up.
 *
 * - every check passes: 200, status "ok"
 * - only optional checks fail: 200, status "degraded" (the API still works,
 *   e.g. without the cache, so a load balancer keeps sending traffic)
 * - a required check fails: 503, status "fail", so a load balancer stops
 *   sending traffic to this instance
 *
 * "checks" names every check as "ok" or "fail". The checks are wired in
 * config/definitions.php.
 */
final readonly class HealthAction
{
    /**
     * @param array<string, HealthCheck> $checks         required: the API can't work without them, e.g. "database"
     * @param array<string, HealthCheck> $optionalChecks the API works without them, e.g. "redis"
     *                                                   (keys are the names shown in the response)
     */
    public function __construct(
        private JsonResponseWriter $json,
        private array $checks,
        private array $optionalChecks = [],
    ) {}

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $required = self::run($this->checks);
        $optional = self::run($this->optionalChecks);

        $status = match (true) {
            in_array('fail', $required, true) => 'fail',
            in_array('fail', $optional, true) => 'degraded',
            default => 'ok',
        };

        return $this->json->write(
            $response,
            ['status' => $status, 'checks' => $required + $optional],
            $status === 'fail' ? 503 : 200,
        );
    }

    /**
     * @param array<string, HealthCheck> $checks
     *
     * @return array<string, 'ok'|'fail'>
     */
    private static function run(array $checks): array
    {
        $results = [];

        foreach ($checks as $name => $check) {
            $results[$name] = $check->isHealthy() ? 'ok' : 'fail';
        }

        return $results;
    }
}
