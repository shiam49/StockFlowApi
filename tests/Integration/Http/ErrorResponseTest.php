<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use PHPUnit\Framework\Attributes\Test;
use RuntimeException;

/**
 * Errors from the real app come back as application/problem+json.
 */
final class ErrorResponseTest extends HttpTestCase
{
    #[Test]
    public function unknown_route_returns_404_problem_details(): void
    {
        $response = $this->createApp()->handle($this->createRequest('GET', '/v1/does-not-exist'));

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('application/problem+json', $response->getHeaderLine('Content-Type'));

        $problem = $this->decodeJsonResponse($response);
        self::assertSame('about:blank', $problem['type']);
        self::assertSame('Not Found', $problem['title']);
        self::assertSame(404, $problem['status']);
        self::assertSame('Not found.', $problem['detail']);
    }

    #[Test]
    public function wrong_http_method_returns_405_with_allow_header(): void
    {
        $response = $this->createApp()->handle($this->createRequest('POST', '/v1/health'));

        self::assertSame(405, $response->getStatusCode());
        self::assertSame('GET', $response->getHeaderLine('Allow'));
        self::assertSame('Method Not Allowed', $this->decodeJsonResponse($response)['title']);
    }

    #[Test]
    public function unexpected_exception_returns_500_problem_details(): void
    {
        $app = $this->createApp();
        $app->get('/test/fail', function (): never {
            throw new RuntimeException('Something broke');
        });

        $response = $app->handle($this->createRequest('GET', '/test/fail'));

        self::assertSame(500, $response->getStatusCode());

        $problem = $this->decodeJsonResponse($response);
        self::assertSame('Internal Server Error', $problem['title']);
        self::assertArrayNotHasKey('detail', $problem);
    }
}
