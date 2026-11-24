<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Response;

use Makamay\StockFlow\Application\Product\ProductViewDto;
use Makamay\StockFlow\Domain\Product\Product;

/**
 * The JSON shape of a product in API responses, in one place so every
 * product endpoint returns the same fields. The Domain class stays free of
 * output concerns.
 *
 * The category is given by its ID only, so a list of products does not
 * have to load every category.
 */
final class ProductResponse
{
    /**
     * @return array{id: string, sku: string, name: string, price: array{amount: int, currency: string}, categoryId: string, active: bool}
     */
    public static function fromProduct(Product $product): array
    {
        return self::fromView(ProductViewDto::fromProduct($product));
    }

    /**
     * @return array{id: string, sku: string, name: string, price: array{amount: int, currency: string}, categoryId: string, active: bool}
     */
    public static function fromView(ProductViewDto $product): array
    {
        return [
            'id' => $product->id,
            'sku' => $product->sku,
            'name' => $product->name,
            'price' => [
                'amount' => $product->priceAmount,
                'currency' => $product->priceCurrency,
            ],
            'categoryId' => $product->categoryId,
            'active' => $product->active,
        ];
    }
}
