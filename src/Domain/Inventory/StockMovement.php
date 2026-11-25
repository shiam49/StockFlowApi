<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Inventory;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;

/**
 * One change of a product's on-hand quantity, kept as history: how much it
 * changed (positive = added, negative = removed), why, and the quantity
 * afterwards. Movements are never changed or deleted.
 *
 * Created by StockItem::adjust(), which changes the quantity at the same
 * time, so the history always matches the stock.
 *
 * Plain PHP: the Doctrine mapping lives in
 * src/Infrastructure/Doctrine/Mapping/Makamay.StockFlow.Domain.Inventory.StockMovement.dcm.xml.
 */
final class StockMovement
{
    // Stored as a string so Doctrine can map it with a built-in type;
    // id() returns it as a value object.
    private readonly string $id;

    private readonly Product $product;

    private readonly int $quantityChange;

    private readonly StockMovementReason $reason;

    private readonly int $onHandAfter;

    private readonly DateTimeImmutable $occurredAt;

    /**
     * @throws InvalidArgumentException when the change is 0 or the quantity afterwards is negative
     */
    public function __construct(
        StockMovementId $id,
        Product $product,
        int $quantityChange,
        StockMovementReason $reason,
        int $onHandAfter,
    ) {
        if ($quantityChange === 0) {
            throw new InvalidArgumentException('The quantity change must not be 0.');
        }

        if ($onHandAfter < 0) {
            throw new InvalidArgumentException('The quantity on hand must not be negative.');
        }

        $this->id = $id->value;
        $this->product = $product;
        $this->quantityChange = $quantityChange;
        $this->reason = $reason;
        $this->onHandAfter = $onHandAfter;
        $this->occurredAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function id(): StockMovementId
    {
        return StockMovementId::fromString($this->id);
    }

    public function product(): Product
    {
        return $this->product;
    }

    public function productId(): ProductId
    {
        return $this->product->id();
    }

    public function quantityChange(): int
    {
        return $this->quantityChange;
    }

    public function reason(): StockMovementReason
    {
        return $this->reason;
    }

    public function onHandAfter(): int
    {
        return $this->onHandAfter;
    }

    public function occurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
