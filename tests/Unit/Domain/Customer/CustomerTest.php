<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Domain\Customer;

use Faker\Factory;
use InvalidArgumentException;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CustomerTest extends TestCase
{
    #[Test]
    public function it_keeps_its_details(): void
    {
        $faker = Factory::create();
        $id = CustomerId::generate();
        $name = $faker->name();
        $email = Email::fromString($faker->safeEmail());

        $customer = new Customer($id, $name, $email);

        self::assertSame($id->value, $customer->id()->value);
        self::assertSame($name, $customer->name());
        self::assertSame($email->value, $customer->email()->value);
    }

    #[Test]
    public function it_trims_the_name(): void
    {
        $customer = new Customer(CustomerId::generate(), "  Max Mustermann \n", Email::fromString('max@example.com'));

        self::assertSame('Max Mustermann', $customer->name());
    }

    #[Test]
    public function it_accepts_a_name_of_the_maximum_length_counted_in_characters(): void
    {
        $name = str_repeat('é', Customer::NAME_MAX_LENGTH);

        self::assertSame($name, (new Customer(CustomerId::generate(), $name, Email::fromString('ada@example.com')))->name());
    }

    #[Test]
    #[DataProvider('invalidNames')]
    public function it_rejects_an_invalid_name(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Customer(CustomerId::generate(), $name, Email::fromString('max@example.com'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidNames(): iterable
    {
        yield 'empty' => [''];
        yield 'only spaces' => ['   '];
        yield 'too long' => [str_repeat('a', Customer::NAME_MAX_LENGTH + 1)];
    }
}
