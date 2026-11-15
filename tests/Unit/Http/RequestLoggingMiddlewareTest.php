<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Http\Api\Middleware\RequestLoggingMiddleware;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Monolog\Processor\UidProcessor;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class RequestLoggingMiddlewareTest extends TestCase
{
    #[Test]
    public function it_logs_one_line_per_request_with_the_request_id(): void
    {
        $logs = new TestHandler();
        $uidProcessor = new UidProcessor(16);
        $middleware = new RequestLoggingMiddleware(new Logger('test', [$logs], [$uidProcessor]), $uidProcessor);

        $request = (new ServerRequestFactory())->createServerRequest('GET', '/v1/products?token=secret');
        $response = $middleware->process($request, $this->handlerReturning(404));

        self::assertSame($uidProcessor->getUid(), $response->getHeaderLine('X-Request-Id'));

        $records = $logs->getRecords();
        self::assertCount(1, $records);
        self::assertSame('GET /v1/products 404', $records[0]->message);
        self::assertSame('/v1/products', $records[0]->context['path']);
        self::assertSame(404, $records[0]->context['status']);
        self::assertIsFloat($records[0]->context['duration_ms']);
        self::assertSame($uidProcessor->getUid(), $records[0]->extra['uid']);
    }

    private function handlerReturning(int $status): RequestHandlerInterface
    {
        return new readonly class ($status) implements RequestHandlerInterface {
            public function __construct(private int $status) {}

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return (new ResponseFactory())->createResponse($this->status);
            }
        };
    }
}
