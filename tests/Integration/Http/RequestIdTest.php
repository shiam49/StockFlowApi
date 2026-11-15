<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use PHPUnit\Framework\Attributes\Test;

/**
 * Every response, including error responses, carries the request ID.
 */
final class RequestIdTest extends HttpTestCase
{
    #[Test]
    public function successful_response_has_a_request_id(): void
    {
        $response = $this->createApp()->handle($this->createRequest('GET', '/v1/health'));

        self::assertMatchesRegularExpression('/^[0-9a-f]{16}$/', $response->getHeaderLine('X-Request-Id'));
    }

    #[Test]
    public function error_response_has_a_request_id(): void
    {
        $response = $this->createApp()->handle($this->createRequest('GET', '/v1/does-not-exist'));

        self::assertSame(404, $response->getStatusCode());
        self::assertMatchesRegularExpression('/^[0-9a-f]{16}$/', $response->getHeaderLine('X-Request-Id'));
    }
}
