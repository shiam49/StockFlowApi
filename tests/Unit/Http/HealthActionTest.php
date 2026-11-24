<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Application\Health\HealthCheck;
use Makamay\StockFlow\Http\Api\Action\HealthAction;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

/**
 * HealthAction with fake checks, so failures can be tested without
 * stopping MySQL or Redis. "database" is required, "redis" optional.
 */
final class HealthActionTest extends TestCase
{
    /**
     * @param array{status: string, checks: array<string, string>} $expectedBody
     */
    #[Test]
    #[DataProvider('checkResults')]
    public function it_reports_the_status_for_the_check_results(
        bool $databaseHealthy,
        bool $redisHealthy,
        int $expectedStatusCode,
        array $expectedBody,
    ): void {
        $action = new HealthAction(
            new JsonResponseWriter(),
            ['database' => self::check($databaseHealthy)],
            ['redis' => self::check($redisHealthy)],
        );

        $response = $action(
            (new ServerRequestFactory())->createServerRequest('GET', '/v1/health'),
            (new ResponseFactory())->createResponse(),
        );

        self::assertSame($expectedStatusCode, $response->getStatusCode());
        self::assertSame($expectedBody, json_decode((string) $response->getBody(), true));
    }

    /**
     * @return iterable<string, array{bool, bool, int, array{status: string, checks: array<string, string>}}>
     */
    public static function checkResults(): iterable
    {
        yield 'all pass' => [true, true, 200, ['status' => 'ok', 'checks' => ['database' => 'ok', 'redis' => 'ok']]];
        yield 'optional check fails' => [true, false, 200, ['status' => 'degraded', 'checks' => ['database' => 'ok', 'redis' => 'fail']]];
        yield 'required check fails' => [false, true, 503, ['status' => 'fail', 'checks' => ['database' => 'fail', 'redis' => 'ok']]];
        yield 'both fail' => [false, false, 503, ['status' => 'fail', 'checks' => ['database' => 'fail', 'redis' => 'fail']]];
    }

    #[Test]
    public function optional_checks_can_be_left_out(): void
    {
        $action = new HealthAction(new JsonResponseWriter(), ['database' => self::check(true)]);

        $response = $action(
            (new ServerRequestFactory())->createServerRequest('GET', '/v1/health'),
            (new ResponseFactory())->createResponse(),
        );

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            ['status' => 'ok', 'checks' => ['database' => 'ok']],
            json_decode((string) $response->getBody(), true),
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
