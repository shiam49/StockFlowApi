<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Http\Api\Request\LoginRequest;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class LoginRequestTest extends TestCase
{
    #[Test]
    public function it_reads_a_valid_body_and_keeps_the_password_as_typed(): void
    {
        $request = LoginRequest::fromParsedBody(['email' => ' Max@Example.com ', 'password' => ' weak ']);

        self::assertSame('max@example.com', $request->email->value);
        self::assertSame(' weak ', $request->password);
    }

    #[Test]
    public function it_reports_every_missing_field_at_once(): void
    {
        self::assertSame([
            'email' => ['This field is required.'],
            'password' => ['This field is required.'],
        ], self::errorsFor(null));
    }

    /**
     * @param array<string, mixed> $changes fields that replace those of a valid body
     * @param array<string, list<string>> $expectedErrors
     */
    #[Test]
    #[DataProvider('invalidFields')]
    public function it_reports_an_invalid_field(array $changes, array $expectedErrors): void
    {
        self::assertSame(
            $expectedErrors,
            self::errorsFor(array_merge(['email' => 'max@example.com', 'password' => 'Secret123'], $changes)),
        );
    }

    /**
     * @return iterable<string, array{array<string, mixed>, array<string, list<string>>}>
     */
    public static function invalidFields(): iterable
    {
        yield 'email without @' => [
            ['email' => 'max.example.com'],
            ['email' => ['"max.example.com" is not a valid email address.']],
        ];
        yield 'password not a string' => [
            ['password' => 12345678],
            ['password' => ['This field must be a string.']],
        ];
        yield 'password empty' => [
            ['password' => ''],
            ['password' => ['This field must not be empty.']],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    private static function errorsFor(mixed $body): array
    {
        try {
            LoginRequest::fromParsedBody($body);
        } catch (ValidationException $exception) {
            return $exception->errors();
        }

        self::fail('Expected a ValidationException.');
    }
}
