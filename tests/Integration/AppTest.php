<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;

/**
 * Checks that config/app.php builds a Slim app that handles requests.
 */
final class AppTest extends TestCase
{
    #[Test]
    public function unknown_route_returns_a_json_404_response(): void
    {
        $app = require dirname(__DIR__, 2) . '/config/app.php';
        self::assertInstanceOf(App::class, $app);

        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/v1/does-not-exist')
            ->withHeader('Accept', 'application/json');

        $response = $app->handle($request);

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('application/json', $response->getHeaderLine('Content-Type'));
    }
}
