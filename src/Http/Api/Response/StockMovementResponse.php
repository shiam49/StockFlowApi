<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Response;

use Makamay\StockFlow\Domain\Inventory\StockMovement;

/**
 * The JSON shape of a stock movement in API responses.
 */
final class StockMovementResponse
{
    /**
     * @return array{id: string, productId: string, quantityChange: int, reason: string, onHandAfter: int, occurredAt: string}
     */
    public static function fromMovement(StockMovement $movement): array
    {
        return [
            'id' => $movement->id()->value,
            'productId' => $movement->productId()->value,
            'quantityChange' => $movement->quantityChange(),
            'reason' => $movement->reason()->value,
            'onHandAfter' => $movement->onHandAfter(),
            'occurredAt' => $movement->occurredAt()->format(DATE_ATOM),
        ];
    }
}
