<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration;

use Makamay\StockFlow\Tests\Integration\Http\HttpTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Checks that config/app.php builds a Slim app that handles requests.
 */
final class AppTest extends HttpTestCase
{
    #[Test]
    public function unknown_route_returns_a_json_404_response(): void
    {
        $response = $this->createApp()->handle($this->createRequest('GET', '/v1/does-not-exist'));

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('application/json', $response->getHeaderLine('Content-Type'));
    }
}
