<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Product;

use Makamay\StockFlow\Application\Product\ProductViewDto;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ProductViewDtoTest extends TestCase
{
    #[Test]
    public function from_product_copies_the_product_data(): void
    {
        $productId = ProductId::generate();
        $categoryId = CategoryId::generate();
        $product = new Product(
            $productId,
            Sku::fromString('TSH-BLK-M'),
            'Black T-shirt, size M',
            new Money(1999, 'EUR'),
            new Category($categoryId, 'Clothing'),
        );
        $product->deactivate();

        $view = ProductViewDto::fromProduct($product);

        self::assertSame($productId->value, $view->id);
        self::assertSame('TSH-BLK-M', $view->sku);
        self::assertSame('Black T-shirt, size M', $view->name);
        self::assertSame(1999, $view->priceAmount);
        self::assertSame('EUR', $view->priceCurrency);
        self::assertSame($categoryId->value, $view->categoryId);
        self::assertFalse($view->active);
    }

    #[Test]
    public function from_array_reads_back_what_to_array_wrote(): void
    {
        $view = self::view();

        self::assertEquals($view, ProductViewDto::fromArray($view->toArray()));
    }

    /**
     * @param array<mixed> $data
     */
    #[Test]
    #[DataProvider('dataWithAnUnexpectedShape')]
    public function from_array_returns_null_for_data_with_an_unexpected_shape(array $data): void
    {
        self::assertNull(ProductViewDto::fromArray($data));
    }

    /**
     * @return iterable<string, array{array<mixed>}>
     */
    public static function dataWithAnUnexpectedShape(): iterable
    {
        $valid = self::view()->toArray();

        yield 'empty' => [[]];

        $missingName = $valid;
        unset($missingName['name']);
        yield 'missing field' => [$missingName];

        $idAsNumber = $valid;
        $idAsNumber['id'] = 42;
        yield 'id is not a string' => [$idAsNumber];

        $amountAsString = $valid;
        $amountAsString['priceAmount'] = '1999';
        yield 'price amount is a string' => [$amountAsString];

        $amountAsFloat = $valid;
        $amountAsFloat['priceAmount'] = 19.99;
        yield 'price amount is a float' => [$amountAsFloat];

        $activeAsNumber = $valid;
        $activeAsNumber['active'] = 1;
        yield 'active is not a boolean' => [$activeAsNumber];

        yield 'old API shape with a nested price' => [[
            'id' => $valid['id'],
            'sku' => $valid['sku'],
            'name' => $valid['name'],
            'price' => ['amount' => 1999, 'currency' => 'EUR'],
            'categoryId' => $valid['categoryId'],
            'active' => true,
        ]];
    }

    private static function view(): ProductViewDto
    {
        return new ProductViewDto(
            ProductId::generate()->value,
            'TSH-BLK-M',
            'Black T-shirt, size M',
            1999,
            'EUR',
            CategoryId::generate()->value,
            true,
        );
    }
}
