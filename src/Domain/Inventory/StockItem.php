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
 * starts at 0. Nothing reserves stock yet, so reserved is always 0 for now.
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
