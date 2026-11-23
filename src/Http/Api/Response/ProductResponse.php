<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Response;

use Makamay\StockFlow\Domain\Product\Product;

/**
 * The JSON shape of a product in API responses, in one place so every
 * product endpoint returns the same fields. The Domain class stays free of
 * output concerns.
 */
final class ProductResponse
{
    /**
     * @return array{id: string, sku: string, name: string, price: array{amount: int, currency: string}, categoryId: string, active: bool}
     */
    public static function fromProduct(Product $product): array
    {
        return [
            'id' => $product->id()->value,
            'sku' => $product->sku()->value,
            'name' => $product->name(),
            'price' => [
                'amount' => $product->price()->amount,
                'currency' => $product->price()->currency,
            ],
            'categoryId' => $product->category()->id()->value,
            'active' => $product->isActive(),
        ];
    }
}
