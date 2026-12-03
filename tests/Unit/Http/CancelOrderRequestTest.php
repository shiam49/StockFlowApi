<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Http\Api\Request\CancelOrderRequest;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CancelOrderRequestTest extends TestCase
{
    #[Test]
    #[DataProvider('bodiesWithoutAReason')]
    public function the_reason_is_optional(mixed $body): void
    {
        self::assertNull(CancelOrderRequest::fromParsedBody($body)->reason);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function bodiesWithoutAReason(): iterable
    {
        yield 'no body' => [null];
        yield 'empty object' => [[]];
        yield 'reason null' => [['reason' => null]];
    }

    #[Test]
    public function it_trims_the_reason(): void
    {
        self::assertSame('Too late.', CancelOrderRequest::fromParsedBody(['reason' => '  Too late. '])->reason);
    }

    #[Test]
    #[DataProvider('invalidReasons')]
    public function an_invalid_reason_is_a_field_error(mixed $reason, string $message): void
    {
        try {
            CancelOrderRequest::fromParsedBody(['reason' => $reason]);
            self::fail('Expected a ValidationException.');
        } catch (ValidationException $exception) {
            self::assertSame(['reason' => [$message]], $exception->errors());
        }
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function invalidReasons(): iterable
    {
        yield 'empty' => ['  ', 'This field must not be empty.'];
        yield 'too long' => [str_repeat('x', 501), 'This field must not be longer than 500 characters.'];
        yield 'not a string' => [42, 'This field must be a string.'];
    }
}
