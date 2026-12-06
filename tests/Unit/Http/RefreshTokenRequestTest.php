<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Http\Api\Request\RefreshTokenRequest;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class RefreshTokenRequestTest extends TestCase
{
    #[Test]
    public function it_reads_the_refresh_token(): void
    {
        $token = bin2hex(random_bytes(32));

        self::assertSame($token, RefreshTokenRequest::fromParsedBody(['refreshToken' => $token])->refreshToken);
    }

    /**
     * @param list<string> $expectedErrors
     */
    #[Test]
    #[DataProvider('invalidBodies')]
    public function it_rejects_an_invalid_body(mixed $body, array $expectedErrors): void
    {
        try {
            RefreshTokenRequest::fromParsedBody($body);
            self::fail('Expected a ValidationException.');
        } catch (ValidationException $exception) {
            self::assertSame(['refreshToken' => $expectedErrors], $exception->errors());
        }
    }

    /**
     * @return iterable<string, array{mixed, list<string>}>
     */
    public static function invalidBodies(): iterable
    {
        yield 'no body' => [null, ['This field is required.']];
        yield 'not a string' => [['refreshToken' => 123], ['This field must be a string.']];
        yield 'empty' => [['refreshToken' => ' '], ['This field must not be empty.']];
        yield 'too long' => [['refreshToken' => str_repeat('a', 129)], ['This field must not be longer than 128 characters.']];
    }
}
