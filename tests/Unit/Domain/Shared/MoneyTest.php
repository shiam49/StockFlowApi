<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Domain\Shared;

use Faker\Factory;
use InvalidArgumentException;
use Makamay\StockFlow\Domain\Shared\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    #[Test]
    public function it_keeps_the_amount_in_minor_units_and_the_currency(): void
    {
        $faker = Factory::create();
        $amount = $faker->numberBetween(0, 1_000_000);
        $currency = $faker->currencyCode();

        $money = new Money($amount, $currency);

        self::assertSame($amount, $money->amount);
        self::assertSame($currency, $money->currency);
    }

    #[Test]
    public function zero_is_allowed(): void
    {
        self::assertSame(0, (new Money(0, 'EUR'))->amount);
    }

    #[Test]
    public function it_rejects_a_negative_amount(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Money(-1, 'EUR');
    }

    #[Test]
    #[DataProvider('invalidCurrencies')]
    public function it_rejects_an_invalid_currency_code(string $currency): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Money(100, $currency);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidCurrencies(): iterable
    {
        yield 'empty' => [''];
        yield 'lowercase' => ['eur'];
        yield 'too short' => ['EU'];
        yield 'too long' => ['EURO'];
        yield 'symbol' => ['€'];
    }
}
