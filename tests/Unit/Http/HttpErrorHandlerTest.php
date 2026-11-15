<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Http\Api\Error\HttpErrorHandler;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Slim\CallableResolver;
use Slim\Exception\HttpNotFoundException;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Throwable;

/**
 * Checks what the error handler reveals with and without debug mode,
 * and what it logs.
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

    #[Test]
    public function server_error_is_logged_with_the_exception(): void
    {
        $exception = new RuntimeException('Database is down');
        $logs = new TestHandler();

        $this->handle($exception, displayErrorDetails: false, logs: $logs);

        self::assertTrue($logs->hasErrorThatContains('Database is down'));
        self::assertSame($exception, $logs->getRecords()[0]->context['exception']);
    }

    #[Test]
    public function client_error_is_not_logged(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/v1/missing');
        $logs = new TestHandler();

        $this->handle(new HttpNotFoundException($request), displayErrorDetails: false, logs: $logs);

        self::assertSame([], $logs->getRecords());
    }

    /**
     * Calls the handler like Slim's error middleware does. Logging is on
     * only when a TestHandler is given to collect the log records.
     */
    private function handle(Throwable $exception, bool $displayErrorDetails, ?TestHandler $logs = null): string
    {
        $logger = $logs === null ? null : new Logger('test', [$logs]);
        $handler = new HttpErrorHandler(new CallableResolver(), new ResponseFactory(), $logger);
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/v1/anything');

        $response = $handler($request, $exception, $displayErrorDetails, $logs !== null, false);

        self::assertSame('application/problem+json', $response->getHeaderLine('Content-Type'));

        return (string) $response->getBody();
    }
}
