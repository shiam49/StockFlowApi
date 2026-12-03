<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Inventory;

use InvalidArgumentException;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;

/**
 * The stock of one product: how many units are in the warehouse (on hand),
 * how many of them are held for orders (reserved) and how many can still be
 * sold (available). Every product has exactly one stock item; a new one
 * starts at 0.
 *
 * The on-hand quantity only changes through adjust(), which returns a
 * StockMovement for the history. reserve() holds units for a placed order:
 * they stay on hand, but can no longer be ordered or removed. ship() sends
 * reserved units out: on hand and reserved both go down. release() gives
 * reserved units back when an order is cancelled.
 *
 * Plain PHP: the Doctrine mapping lives in
 * src/Infrastructure/Doctrine/Mapping/Makamay.StockFlow.Domain.Inventory.StockItem.dcm.xml.
 */
final class StockItem
{
    // The product is also the stock item's identity (the primary key of
    // stock_items is product_id), so there is no separate stock item ID.
    private readonly Product $product;

    private int $onHand;

    private int $reserved;

    public function __construct(Product $product)
    {
        $this->product = $product;
        $this->onHand = 0;
        $this->reserved = 0;
    }

    /**
     * Whether adjust() accepts this change: units can only be removed while
     * they are available, so on hand never drops below what is reserved.
     */
    public function canAdjustBy(int $quantityChange): bool
    {
        return $this->onHand + $quantityChange >= $this->reserved;
    }

    /**
     * Adds (positive) or removes (negative) units and returns the movement
     * that records the change.
     *
     * @throws InvalidArgumentException when the change is 0 or would remove more units than are available
     */
    public function adjust(int $quantityChange, StockMovementReason $reason): StockMovement
    {
        if ($quantityChange === 0) {
            throw new InvalidArgumentException('The quantity change must not be 0.');
        }

        if (!$this->canAdjustBy($quantityChange)) {
            throw new InvalidArgumentException(sprintf(
                'Cannot remove %d units: only %d are available.',
                -$quantityChange,
                $this->available(),
            ));
        }

        $this->onHand += $quantityChange;

        return new StockMovement(StockMovementId::generate(), $this->product, $quantityChange, $reason, $this->onHand);
    }

    /**
     * Whether reserve() accepts this quantity: only available units can be
     * reserved.
     */
    public function canReserve(int $quantity): bool
    {
        return $quantity <= $this->available();
    }

    /**
     * Holds units for an order. They stay on hand until the order is shipped
     * (or are released again when it is cancelled).
     *
     * @throws InvalidArgumentException when the quantity is less than 1 or more than is available
     */
    public function reserve(int $quantity): void
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('The quantity to reserve must be at least 1.');
        }

        if (!$this->canReserve($quantity)) {
            throw new InvalidArgumentException(sprintf(
                'Cannot reserve %d units: only %d are available.',
                $quantity,
                $this->available(),
            ));
        }

        $this->reserved += $quantity;
    }

    /**
     * Sends reserved units out of the warehouse (for a shipped order) and
     * returns the movement that records it, with reason "shipped".
     *
     * @throws InvalidArgumentException when the quantity is less than 1 or more than is reserved
     */
    public function ship(int $quantity): StockMovement
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('The quantity to ship must be at least 1.');
        }

        if ($quantity > $this->reserved) {
            throw new InvalidArgumentException(sprintf(
                'Cannot ship %d units: only %d are reserved.',
                $quantity,
                $this->reserved,
            ));
        }

        $this->reserved -= $quantity;
        $this->onHand -= $quantity;

        return new StockMovement(StockMovementId::generate(), $this->product, -$quantity, StockMovementReason::Shipped, $this->onHand);
    }

    /**
     * Gives reserved units back (for a cancelled order): they are available
     * again. On hand doesn't change, so no stock movement is recorded.
     *
     * @throws InvalidArgumentException when the quantity is less than 1 or more than is reserved
     */
    public function release(int $quantity): void
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('The quantity to release must be at least 1.');
        }

        if ($quantity > $this->reserved) {
            throw new InvalidArgumentException(sprintf(
                'Cannot release %d units: only %d are reserved.',
                $quantity,
                $this->reserved,
            ));
        }

        $this->reserved -= $quantity;
    }

    public function product(): Product
    {
        return $this->product;
    }

    public function productId(): ProductId
    {
        return $this->product->id();
    }

    public function onHand(): int
    {
        return $this->onHand;
    }

    public function reserved(): int
    {
        return $this->reserved;
    }

    /**
     * Units that can still be ordered: on hand minus reserved.
     */
    public function available(): int
    {
        return $this->onHand - $this->reserved;
    }
}
