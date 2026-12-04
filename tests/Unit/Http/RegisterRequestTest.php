<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Http\Api\Request\RegisterRequest;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class RegisterRequestTest extends TestCase
{
    private const string PASSWORD_RULES = 'The password must be 8 to 128 characters long and contain at least one uppercase letter, one lowercase letter and one digit.';

    #[Test]
    public function it_reads_a_valid_body_and_keeps_the_password_as_typed(): void
    {
        $request = RegisterRequest::fromParsedBody([
            'name' => ' Max Mustermann ',
            'email' => ' Max@Example.com ',
            'password' => ' Secret123 ',
        ]);

        self::assertSame('Max Mustermann', $request->name);
        self::assertSame('max@example.com', $request->email->value);
        self::assertSame(' Secret123 ', $request->password->value);
    }

    #[Test]
    public function it_reports_every_missing_field_at_once(): void
    {
        self::assertSame([
            'name' => ['This field is required.'],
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
            self::errorsFor(array_merge(['name' => 'Max Mustermann', 'email' => 'max@example.com', 'password' => 'Secret123'], $changes)),
        );
    }

    /**
     * @return iterable<string, array{array<string, mixed>, array<string, list<string>>}>
     */
    public static function invalidFields(): iterable
    {
        yield 'name empty' => [
            ['name' => ' '],
            ['name' => ['This field must not be empty.']],
        ];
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
            ['password' => [self::PASSWORD_RULES]],
        ];
        yield 'password without a digit' => [
            ['password' => 'SecretPass'],
            ['password' => [self::PASSWORD_RULES]],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    private static function errorsFor(mixed $body): array
    {
        try {
            RegisterRequest::fromParsedBody($body);
        } catch (ValidationException $exception) {
            return $exception->errors();
        }

        self::fail('Expected a ValidationException.');
    }
}
