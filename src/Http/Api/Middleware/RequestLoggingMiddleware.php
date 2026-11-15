<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Middleware;

use Monolog\Processor\UidProcessor;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

/**
 * Logs one line per request, for example
 * "GET /v1/health 200" with method, path, status and duration in ms.
 *
 * Every log record of a request carries the same ID (Monolog's UidProcessor,
 * see config/definitions.php). This middleware returns that ID in the
 * X-Request-Id response header, so a client can report it and we can find
 * all log lines of that request.
 *
 * Only the path is logged, not the query string, which could contain secrets.
 */
final readonly class RequestLoggingMiddleware implements MiddlewareInterface
{
    public function __construct(
        private LoggerInterface $logger,
        private UidProcessor $uidProcessor,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $start = hrtime(true);

        $response = $handler->handle($request);

        $method = $request->getMethod();
        $path = $request->getUri()->getPath();
        $status = $response->getStatusCode();

        $this->logger->info(sprintf('%s %s %d', $method, $path, $status), [
            'method' => $method,
            'path' => $path,
            'status' => $status,
            'duration_ms' => round((hrtime(true) - $start) / 1_000_000, 1),
        ]);

        return $response->withHeader('X-Request-Id', $this->uidProcessor->getUid());
    }
}
