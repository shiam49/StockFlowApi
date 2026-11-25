<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Domain\Customer;

use Faker\Factory;
use InvalidArgumentException;
use Makamay\StockFlow\Domain\Customer\Email;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class EmailTest extends TestCase
{
    #[Test]
    public function it_accepts_a_valid_address(): void
    {
        $address = Factory::create()->safeEmail();

        self::assertSame(strtolower($address), Email::fromString($address)->value);
    }

    #[Test]
    public function it_trims_and_lowercases_the_address(): void
    {
        self::assertSame('max@example.com', Email::fromString("  Max@Example.COM \n")->value);
    }

    #[Test]
    public function it_accepts_an_address_of_the_maximum_length(): void
    {
        $address = self::addressOfLength(Email::MAX_LENGTH);

        self::assertSame($address, Email::fromString($address)->value);
    }

    #[Test]
    #[DataProvider('invalidAddresses')]
    public function it_rejects_an_invalid_address(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('"%s" is not a valid email address.', trim($value)));

        Email::fromString($value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidAddresses(): iterable
    {
        yield 'empty' => [''];
        yield 'no @' => ['max.example.com'];
        yield 'no domain' => ['ada@'];
        yield 'no local part' => ['@example.com'];
        yield 'space inside' => ['max mustermann@example.com'];
        yield 'two @' => ['max@@example.com'];
        yield 'too long' => [self::addressOfLength(Email::MAX_LENGTH + 1)];
    }

    /**
     * A valid-looking address of the given length (at least 200): a local
     * part of 64 characters (the most allowed) and domain labels of at most
     * 63 characters each.
     */
    private static function addressOfLength(int $length): string
    {
        $firstLabelLength = $length - 64 - 1 - (1 + 60) - (1 + 63) - 3;

        return str_repeat('a', 64) . '@' . str_repeat('b', $firstLabelLength) . '.' . str_repeat('c', 60) . '.' . str_repeat('d', 63) . '.de';
    }
}
