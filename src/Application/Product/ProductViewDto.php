<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Product;

use Makamay\StockFlow\Domain\Product\Product;

/**
 * A product as plain data, for reading only. Unlike the Product entity it
 * is not managed by Doctrine, so it can be cached and read back safely:
 * changing a view never changes the database.
 */
final readonly class ProductViewDto
{
    public function __construct(
        public string $id,
        public string $sku,
        public string $name,
        public int $priceAmount,
        public string $priceCurrency,
        public string $categoryId,
        public bool $active,
    ) {}

    public static function fromProduct(Product $product): self
    {
        return new self(
            $product->id()->value,
            $product->sku()->value,
            $product->name(),
            $product->price()->amount,
            $product->price()->currency,
            $product->category()->id()->value,
            $product->isActive(),
        );
    }

    /**
     * The view as an array for the cache; fromArray() reads it back.
     *
     * @return array{id: string, sku: string, name: string, priceAmount: int, priceCurrency: string, categoryId: string, active: bool}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'priceAmount' => $this->priceAmount,
            'priceCurrency' => $this->priceCurrency,
            'categoryId' => $this->categoryId,
            'active' => $this->active,
        ];
    }

    /**
     * Rebuilds a view from toArray()'s output.
     *
     * @param array<mixed> $data
     *
     * @return self|null null when a field is missing or has the wrong type,
     *                   e.g. an entry cached before the fields changed
     */
    public static function fromArray(array $data): ?self
    {
        $id = $data['id'] ?? null;
        $sku = $data['sku'] ?? null;
        $name = $data['name'] ?? null;
        $priceAmount = $data['priceAmount'] ?? null;
        $priceCurrency = $data['priceCurrency'] ?? null;
        $categoryId = $data['categoryId'] ?? null;
        $active = $data['active'] ?? null;

        if (
            !is_string($id) || !is_string($sku) || !is_string($name)
            || !is_int($priceAmount) || !is_string($priceCurrency)
            || !is_string($categoryId) || !is_bool($active)
        ) {
            return null;
        }

        return new self($id, $sku, $name, $priceAmount, $priceCurrency, $categoryId, $active);
    }
}
