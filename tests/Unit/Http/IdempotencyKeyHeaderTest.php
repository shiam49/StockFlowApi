<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Http\Api\Request\IdempotencyKeyHeader;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ServerRequestFactory;

final class IdempotencyKeyHeaderTest extends TestCase
{
    #[Test]
    public function a_request_without_the_header_has_no_key(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('POST', '/v1/orders');

        self::assertNull(IdempotencyKeyHeader::read($request));
    }

    #[Test]
    public function it_returns_the_key_as_sent(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('POST', '/v1/orders')
            ->withHeader('Idempotency-Key', '0193a1b2-Retry-Safe');

        self::assertSame('0193a1b2-Retry-Safe', IdempotencyKeyHeader::read($request));
    }

    #[Test]
    public function an_invalid_key_is_a_422_error_on_the_header(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('POST', '/v1/orders')
            ->withHeader('Idempotency-Key', 'has spaces');

        try {
            IdempotencyKeyHeader::read($request);
            self::fail('Expected a ValidationException.');
        } catch (ValidationException $exception) {
            self::assertSame('The request headers are invalid.', $exception->getMessage());
            self::assertSame(
                ['Idempotency-Key' => ['The key must be 1 to 255 visible ASCII characters without spaces.']],
                $exception->errors(),
            );
        }
    }
}
