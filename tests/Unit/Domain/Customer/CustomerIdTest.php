<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Domain\Customer;

use Faker\Factory;
use InvalidArgumentException;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CustomerIdTest extends TestCase
{
    #[Test]
    public function generate_creates_a_uuid_v7(): void
    {
        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            CustomerId::generate()->value,
        );
    }

    #[Test]
    public function generate_creates_a_new_id_each_time(): void
    {
        self::assertNotSame(CustomerId::generate()->value, CustomerId::generate()->value);
    }

    #[Test]
    public function from_string_accepts_a_uuid_and_stores_it_in_lowercase(): void
    {
        $uuid = Factory::create()->uuid();

        self::assertSame($uuid, CustomerId::fromString(strtoupper($uuid))->value);
    }

    #[Test]
    #[DataProvider('invalidIds')]
    public function from_string_rejects_a_value_that_is_not_a_uuid(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);

        CustomerId::fromString($value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidIds(): iterable
    {
        yield 'empty' => [''];
        yield 'number' => ['42'];
        yield 'not hexadecimal' => ['zzzzzzzz-zzzz-7zzz-9zzz-zzzzzzzzzzzz'];
    }
}
