<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;

/**
 * GET /v1/health through the full app: routing, container and action.
 */
final class HealthTest extends TestCase
{
    #[Test]
    public function health_endpoint_returns_status_ok_as_json(): void
    {
        $app = require dirname(__DIR__, 3) . '/config/app.php';
        self::assertInstanceOf(App::class, $app);

        $request = (new ServerRequestFactory())->createServerRequest('GET', '/v1/health');

        $response = $app->handle($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/json', $response->getHeaderLine('Content-Type'));
        self::assertJsonStringEqualsJsonString('{"status": "ok"}', (string) $response->getBody());
    }
}
