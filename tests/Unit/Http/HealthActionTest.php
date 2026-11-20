<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Application\Health\HealthCheck;
use Makamay\StockFlow\Http\Api\Action\HealthAction;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

/**
 * HealthAction with fake checks, so the failure case can be tested
 * without stopping MySQL.
 */
final class HealthActionTest extends TestCase
{
    #[Test]
    public function it_returns_200_when_every_check_passes(): void
    {
        $response = $this->runAction(['database' => self::check(true), 'cache' => self::check(true)]);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            ['status' => 'ok', 'checks' => ['database' => 'ok', 'cache' => 'ok']],
            json_decode((string) $response->getBody(), true),
        );
    }

    #[Test]
    public function it_returns_503_and_names_the_failed_check_when_one_fails(): void
    {
        $response = $this->runAction(['database' => self::check(false), 'cache' => self::check(true)]);

        self::assertSame(503, $response->getStatusCode());
        self::assertSame(
            ['status' => 'fail', 'checks' => ['database' => 'fail', 'cache' => 'ok']],
            json_decode((string) $response->getBody(), true),
        );
    }

    /**
     * @param array<string, HealthCheck> $checks
     */
    private function runAction(array $checks): ResponseInterface
    {
        $action = new HealthAction(new JsonResponseWriter(), $checks);

        return $action(
            (new ServerRequestFactory())->createServerRequest('GET', '/v1/health'),
            (new ResponseFactory())->createResponse(),
        );
    }

    private static function check(bool $healthy): HealthCheck
    {
        return new readonly class ($healthy) implements HealthCheck {
            public function __construct(
                private bool $healthy,
            ) {}

            public function isHealthy(): bool
            {
                return $this->healthy;
            }
        };
    }
}
