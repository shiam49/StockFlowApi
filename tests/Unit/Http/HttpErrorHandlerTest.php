<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Http\Api\Error\HttpErrorHandler;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Slim\CallableResolver;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Throwable;

/**
 * Checks what the error handler reveals with and without debug mode.
 */
final class HttpErrorHandlerTest extends TestCase
{
    #[Test]
    public function exception_details_are_hidden_when_debug_is_off(): void
    {
        $body = $this->handle(new RuntimeException('Database password is wrong'), displayErrorDetails: false);

        self::assertSame(
            '{"type":"about:blank","title":"Internal Server Error","status":500}',
            $body,
        );
    }

    #[Test]
    public function exception_details_are_shown_when_debug_is_on(): void
    {
        $body = $this->handle(new RuntimeException('Database password is wrong'), displayErrorDetails: true);

        self::assertStringContainsString('"class":"RuntimeException"', $body);
        self::assertStringContainsString('"message":"Database password is wrong"', $body);
    }

    private function handle(Throwable $exception, bool $displayErrorDetails): string
    {
        $handler = new HttpErrorHandler(new CallableResolver(), new ResponseFactory());
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/v1/anything');

        $response = $handler($request, $exception, $displayErrorDetails, false, false);

        self::assertSame('application/problem+json', $response->getHeaderLine('Content-Type'));

        return (string) $response->getBody();
    }
}
