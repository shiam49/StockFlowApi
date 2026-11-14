<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use PHPUnit\Framework\Attributes\Test;

/**
 * GET /v1/health through the full app: routing, container and action.
 */
final class HealthTest extends HttpTestCase
{
    #[Test]
    public function health_endpoint_returns_status_ok_as_json(): void
    {
        $response = $this->createApp()->handle($this->createRequest('GET', '/v1/health'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['status' => 'ok'], $this->decodeJsonResponse($response));
    }
}
