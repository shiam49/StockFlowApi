<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Http\Api\Request\CreateCustomerRequest;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CreateCustomerRequestTest extends TestCase
{
    #[Test]
    public function it_reads_a_valid_body(): void
    {
        $request = CreateCustomerRequest::fromParsedBody(['name' => ' Max Mustermann ', 'email' => ' Max@Example.com ']);

        self::assertSame('Max Mustermann', $request->name);
        self::assertSame('max@example.com', $request->email->value);
    }

    #[Test]
    public function it_reports_every_missing_field_at_once(): void
    {
        self::assertSame([
            'name' => ['This field is required.'],
            'email' => ['This field is required.'],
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
            self::errorsFor(array_merge(['name' => 'Max Mustermann', 'email' => 'max@example.com'], $changes)),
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
        yield 'name too long' => [
            ['name' => str_repeat('a', 201)],
            ['name' => ['This field must not be longer than 200 characters.']],
        ];
        yield 'email not a string' => [
            ['email' => 42],
            ['email' => ['This field must be a string.']],
        ];
        yield 'email without @' => [
            ['email' => 'max.example.com'],
            ['email' => ['"max.example.com" is not a valid email address.']],
        ];
        yield 'email too long' => [
            ['email' => str_repeat('a', 250) . '@x.de'],
            ['email' => ['This field must not be longer than 254 characters.']],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    private static function errorsFor(mixed $body): array
    {
        try {
            CreateCustomerRequest::fromParsedBody($body);
        } catch (ValidationException $exception) {
            return $exception->errors();
        }

        self::fail('Expected a ValidationException.');
    }
}
