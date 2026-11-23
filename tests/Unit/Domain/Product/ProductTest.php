<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Domain\Product;

use Faker\Factory;
use InvalidArgumentException;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ProductTest extends TestCase
{
    #[Test]
    public function it_keeps_its_details_and_is_active(): void
    {
        $faker = Factory::create();
        $id = ProductId::generate();
        $sku = Sku::fromString($faker->bothify('SKU-####-??'));
        $name = $faker->sentence(3);
        $price = new Money($faker->numberBetween(100, 100_000), 'EUR');
        $category = self::category();

        $product = new Product($id, $sku, $name, $price, $category);

        self::assertSame($id->value, $product->id()->value);
        self::assertSame($sku->value, $product->sku()->value);
        self::assertSame($name, $product->name());
        self::assertSame($price, $product->price());
        self::assertSame($category, $product->category());
        self::assertTrue($product->isActive());
    }

    #[Test]
    public function it_trims_the_name(): void
    {
        $product = self::productNamed("  Black T-shirt \n");

        self::assertSame('Black T-shirt', $product->name());
    }

    #[Test]
    public function it_accepts_a_name_of_the_maximum_length_counted_in_characters(): void
    {
        $name = str_repeat('é', Product::NAME_MAX_LENGTH);

        self::assertSame($name, self::productNamed($name)->name());
    }

    #[Test]
    #[DataProvider('invalidNames')]
    public function it_rejects_an_invalid_name(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);

        self::productNamed($name);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidNames(): iterable
    {
        yield 'empty' => [''];
        yield 'only spaces' => ['   '];
        yield 'too long' => [str_repeat('a', Product::NAME_MAX_LENGTH + 1)];
    }

    #[Test]
    public function rename_trims_and_checks_the_new_name_like_the_constructor(): void
    {
        $product = self::productNamed('Black T-shirt');

        $product->rename("  Black T-shirt, size M \n");
        self::assertSame('Black T-shirt, size M', $product->name());

        $this->expectException(InvalidArgumentException::class);
        $product->rename('   ');
    }

    #[Test]
    public function change_price_and_move_to_category_replace_them(): void
    {
        $product = self::productNamed('Black T-shirt');
        $price = new Money(1499, 'EUR');
        $category = new Category(CategoryId::generate(), 'Sale');

        $product->changePrice($price);
        $product->moveToCategory($category);

        self::assertSame($price, $product->price());
        self::assertSame($category, $product->category());
    }

    private static function productNamed(string $name): Product
    {
        return new Product(ProductId::generate(), Sku::fromString('TSH-BLK-M'), $name, new Money(1999, 'EUR'), self::category());
    }

    private static function category(): Category
    {
        return new Category(CategoryId::generate(), 'Clothing');
    }
}
