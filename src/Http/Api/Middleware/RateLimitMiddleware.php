<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Middleware;

use Makamay\StockFlow\Application\RateLimit\RateLimiterInterface;
use Makamay\StockFlow\Http\Api\Error\TooManyRequestsException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Limits requests per client IP within a time window.
 * Returns 429 with Retry-After when the limit is exceeded.
 *
 * Each limited route has its own limit, configured in definitions.php.
 */
final readonly class RateLimitMiddleware implements MiddlewareInterface
{
    public function __construct(
        private RateLimiterInterface $limiter,
        private string $name,
        private int $limit,
        private int $windowSeconds,
    ) {}

    /**
     * @throws TooManyRequestsException (429)
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $key = $this->name . ':' . self::clientIp($request);
        $decision = $this->limiter->hit($key, $this->limit, $this->windowSeconds);

        if (!$decision->allowed) {
            throw new TooManyRequestsException($request, $decision->retryAfterSeconds);
        }

        return $handler->handle($request);
    }

    /**
     * The address that connected to PHP (Nginx passes it as REMOTE_ADDR).
     * Behind a load balancer this would be the balancer's address.
     */
    private static function clientIp(ServerRequestInterface $request): string
    {
        $ip = $request->getServerParams()['REMOTE_ADDR'] ?? null;

        return is_string($ip) && $ip !== '' ? $ip : 'unknown';
    }
}
