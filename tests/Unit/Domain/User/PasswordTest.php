<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Domain\User;

use InvalidArgumentException;
use Makamay\StockFlow\Domain\User\Password;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PasswordTest extends TestCase
{
    #[Test]
    #[DataProvider('validPasswords')]
    public function it_keeps_a_valid_password_exactly_as_given(string $value): void
    {
        self::assertSame($value, Password::fromString($value)->value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function validPasswords(): iterable
    {
        yield 'shortest' => ['Secret12'];
        yield 'longest' => ['Aa1' . str_repeat('x', Password::MAX_LENGTH - 3)];
        yield 'spaces are kept' => [' Secret 12 '];
        yield 'letters of other languages' => ['Ölmühle7'];
    }

    #[Test]
    #[DataProvider('invalidPasswords')]
    public function it_rejects_a_password_that_breaks_the_rules(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The password must be 8 to 128 characters long and contain at least one uppercase letter, one lowercase letter and one digit.');

        Password::fromString($value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidPasswords(): iterable
    {
        yield 'empty' => [''];
        yield 'too short' => ['Secret1'];
        yield 'too long' => ['Aa1' . str_repeat('x', Password::MAX_LENGTH - 2)];
        yield 'no uppercase letter' => ['secret12'];
        yield 'no lowercase letter' => ['SECRET12'];
        yield 'no digit' => ['SecretPass'];
    }
}
