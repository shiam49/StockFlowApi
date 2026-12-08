<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use DI\Container;
use Faker\Factory;
use Makamay\StockFlow\Application\RateLimit\RateLimiterInterface;
use Makamay\StockFlow\Http\Api\Middleware\RateLimitMiddleware;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;

/**
 * Tests POST /v1/login with a low rate limit using the full app and Redis.
 * Replaces the login middleware with a stricter limit for this test.
 */
final class RateLimitTest extends DatabaseHttpTestCase
{
    #[Test]
    public function a_login_over_the_limit_gets_429_with_retry_after(): void
    {
        $this->limitLoginsPerMinuteTo(2);
        $ip = self::randomIp();

        $first = $this->logInFrom($ip);
        $second = $this->logInFrom($ip);
        $third = $this->logInFrom($ip);

        // Unknown email: 401, but the attempts still count.
        self::assertSame(401, $first->getStatusCode(), (string) $first->getBody());
        self::assertSame(401, $second->getStatusCode(), (string) $second->getBody());
        self::assertSame(429, $third->getStatusCode(), (string) $third->getBody());
        self::assertMatchesRegularExpression('/^\d+$/', $third->getHeaderLine('Retry-After'));
        self::assertGreaterThan(0, (int) $third->getHeaderLine('Retry-After'));
        self::assertLessThanOrEqual(60, (int) $third->getHeaderLine('Retry-After'));
        self::assertSame(
            ['type' => 'about:blank', 'title' => 'Too Many Requests', 'status' => 429, 'detail' => 'Too many requests. Try again later.'],
            array_diff_key($this->decodeJsonResponse($third), ['exception' => true]),
        );
    }

    #[Test]
    public function another_client_ip_has_its_own_limit(): void
    {
        $this->limitLoginsPerMinuteTo(1);
        $ip = self::randomIp();
        $otherIp = self::randomIp();

        $this->logInFrom($ip);

        self::assertSame(429, $this->logInFrom($ip)->getStatusCode());
        self::assertSame(401, $this->logInFrom($otherIp)->getStatusCode());
    }

    private function limitLoginsPerMinuteTo(int $limit): void
    {
        $container = $this->app->getContainer();
        self::assertInstanceOf(Container::class, $container);
        $limiter = $container->get(RateLimiterInterface::class);
        self::assertInstanceOf(RateLimiterInterface::class, $limiter);

        $container->set('rate_limit.login', new RateLimitMiddleware($limiter, 'login', $limit, 60));
    }

    private function logInFrom(string $ip): ResponseInterface
    {
        return $this->app->handle($this->createRequest(
            'POST',
            '/v1/login',
            ['email' => 'nobody@example.com', 'password' => 'Secret123'],
            ['REMOTE_ADDR' => $ip],
        ));
    }

    /**
     * A new IP per test: Redis keeps the counts for a minute, also between
     * test runs.
     */
    private static function randomIp(): string
    {
        return Factory::create()->ipv4();
    }
}
