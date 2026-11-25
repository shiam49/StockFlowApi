<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Response;

use Makamay\StockFlow\Domain\Inventory\StockItem;

/**
 * The JSON shape of a product's stock in API responses.
 */
final class StockItemResponse
{
    /**
     * @return array{productId: string, onHand: int, reserved: int, available: int}
     */
    public static function fromStockItem(StockItem $stockItem): array
    {
        return [
            'productId' => $stockItem->productId()->value,
            'onHand' => $stockItem->onHand(),
            'reserved' => $stockItem->reserved(),
            'available' => $stockItem->available(),
        ];
    }
}
