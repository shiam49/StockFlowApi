<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Http\Api\Error\TooManyRequestsException;
use Makamay\StockFlow\Http\Api\Middleware\RateLimitMiddleware;
use Makamay\StockFlow\Tests\Unit\Application\RateLimit\InMemoryRateLimiter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class RateLimitMiddlewareTest extends TestCase
{
    private InMemoryRateLimiter $limiter;

    protected function setUp(): void
    {
        $this->limiter = new InMemoryRateLimiter();
    }

    #[Test]
    public function requests_within_the_limit_get_through(): void
    {
        $middleware = new RateLimitMiddleware($this->limiter, 'login', 2, 60);

        foreach ([1, 2] as $_) {
            $response = $middleware->process(self::requestFrom('203.0.113.7'), self::handler());
            self::assertSame(200, $response->getStatusCode());
        }
    }

    #[Test]
    public function a_request_over_the_limit_gets_429_with_the_seconds_to_wait(): void
    {
        $middleware = new RateLimitMiddleware($this->limiter, 'login', 1, 60);
        $middleware->process(self::requestFrom('203.0.113.7'), self::handler());

        try {
            $middleware->process(self::requestFrom('203.0.113.7'), self::handler());
            self::fail('Expected a TooManyRequestsException.');
        } catch (TooManyRequestsException $exception) {
            self::assertSame(60, $exception->retryAfterSeconds);
            self::assertSame('Too many requests. Try again later.', $exception->getMessage());
        }
    }

    #[Test]
    public function requests_are_counted_per_route_name_and_client_ip(): void
    {
        $login = new RateLimitMiddleware($this->limiter, 'login', 10, 60);
        $register = new RateLimitMiddleware($this->limiter, 'register', 10, 60);

        $login->process(self::requestFrom('203.0.113.7'), self::handler());
        $login->process(self::requestFrom('203.0.113.7'), self::handler());
        $login->process(self::requestFrom('198.51.100.1'), self::handler());
        $register->process(self::requestFrom('203.0.113.7'), self::handler());

        self::assertSame(
            ['login:203.0.113.7' => 2, 'login:198.51.100.1' => 1, 'register:203.0.113.7' => 1],
            $this->limiter->hits,
        );
    }

    #[Test]
    public function a_request_without_a_client_ip_is_counted_as_unknown(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('POST', '/v1/login');

        (new RateLimitMiddleware($this->limiter, 'login', 10, 60))->process($request, self::handler());

        self::assertSame(['login:unknown' => 1], $this->limiter->hits);
    }

    private static function requestFrom(string $ip): ServerRequestInterface
    {
        return (new ServerRequestFactory())->createServerRequest('POST', '/v1/login', ['REMOTE_ADDR' => $ip]);
    }

    private static function handler(): RequestHandlerInterface
    {
        return new readonly class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return (new ResponseFactory())->createResponse(200);
            }
        };
    }
}
