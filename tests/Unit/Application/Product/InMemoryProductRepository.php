<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Product;

use Makamay\StockFlow\Application\Product\ProductFilter;
use Makamay\StockFlow\Application\Product\ProductNotFoundException;
use Makamay\StockFlow\Application\Product\ProductRepositoryInterface;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;

/**
 * Keeps products in an array, for unit tests of use cases.
 */
final class InMemoryProductRepository implements ProductRepositoryInterface
{
    /** @var list<Product> */
    public array $saved = [];

    public function save(Product $product): void
    {
        $this->saved[] = $product;
    }

    public function get(ProductId $id): Product
    {
        foreach ($this->saved as $product) {
            if ($product->id()->value === $id->value) {
                return $product;
            }
        }

        throw ProductNotFoundException::withId($id);
    }

    public function existsWithSku(Sku $sku): bool
    {
        foreach ($this->saved as $product) {
            if ($product->sku()->value === $sku->value) {
                return true;
            }
        }

        return false;
    }

    public function search(ProductFilter $filter, int $limit, ?ProductId $after = null): array
    {
        $found = array_filter(
            $this->saved,
            static fn(Product $product): bool => ($filter->categoryId === null || $product->category()->id()->value === $filter->categoryId->value)
                && ($filter->active === null || $product->isActive() === $filter->active)
                && ($after === null || $product->id()->value > $after->value),
        );
        usort($found, static fn(Product $a, Product $b): int => $a->id()->value <=> $b->id()->value);

        return array_slice($found, 0, $limit);
    }
}
