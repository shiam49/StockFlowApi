<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Domain\Shared;

use Faker\Factory;
use InvalidArgumentException;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Inventory\StockMovementId;
use Makamay\StockFlow\Domain\Order\OrderId;
use Makamay\StockFlow\Domain\Order\OrderLineId;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Shared\EntityId;
use Makamay\StockFlow\Domain\User\RefreshTokenId;
use Makamay\StockFlow\Domain\User\UserId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The shared behaviour of all ID classes, run for each of them.
 */
final class EntityIdTest extends TestCase
{
    /**
     * @param class-string<EntityId> $class
     */
    #[Test]
    #[DataProvider('idClasses')]
    public function generate_creates_a_uuid_v7_of_that_class(string $class): void
    {
        $id = $class::generate();

        self::assertInstanceOf($class, $id);
        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            $id->value,
        );
    }

    /**
     * @param class-string<EntityId> $class
     */
    #[Test]
    #[DataProvider('idClasses')]
    public function generate_creates_a_new_id_each_time(string $class): void
    {
        self::assertNotSame($class::generate()->value, $class::generate()->value);
    }

    /**
     * @param class-string<EntityId> $class
     */
    #[Test]
    #[DataProvider('idClasses')]
    public function from_string_accepts_a_uuid_and_stores_it_in_lowercase(string $class): void
    {
        $uuid = Factory::create()->uuid();

        $id = $class::fromString(strtoupper($uuid));

        self::assertInstanceOf($class, $id);
        self::assertSame($uuid, $id->value);
    }

    /**
     * @param class-string<EntityId> $class
     */
    #[Test]
    #[DataProvider('idClassesWithNames')]
    public function from_string_names_the_kind_of_id_in_its_error(string $class, string $name): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('"abc" is not a valid %s ID.', $name));

        $class::fromString('abc');
    }

    #[Test]
    #[DataProvider('invalidIds')]
    public function from_string_rejects_a_value_that_is_not_a_uuid(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);

        ProductId::fromString($value);
    }

    /**
     * @return iterable<string, array{class-string<EntityId>}>
     */
    public static function idClasses(): iterable
    {
        foreach (self::idClassesWithNames() as $label => [$class]) {
            yield $label => [$class];
        }
    }

    /**
     * @return iterable<string, array{class-string<EntityId>, string}>
     */
    public static function idClassesWithNames(): iterable
    {
        yield 'category' => [CategoryId::class, 'category'];
        yield 'product' => [ProductId::class, 'product'];
        yield 'stock movement' => [StockMovementId::class, 'stock movement'];
        yield 'customer' => [CustomerId::class, 'customer'];
        yield 'order' => [OrderId::class, 'order'];
        yield 'order line' => [OrderLineId::class, 'order line'];
        yield 'user' => [UserId::class, 'user'];
        yield 'refresh token' => [RefreshTokenId::class, 'refresh token'];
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
