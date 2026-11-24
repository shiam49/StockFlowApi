<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use PHPUnit\Framework\Attributes\Test;

/**
 * GET /v1/health through the full app: routing, container, action and
 * real checks against the test database and Redis.
 */
final class HealthTest extends HttpTestCase
{
    #[Test]
    public function health_endpoint_reports_the_database_and_redis_as_ok(): void
    {
        $response = $this->createApp()->handle($this->createRequest('GET', '/v1/health'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            ['status' => 'ok', 'checks' => ['database' => 'ok', 'redis' => 'ok']],
            $this->decodeJsonResponse($response),
        );
    }
}
