<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Order;

use InvalidArgumentException;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Shared\Money;

/**
 * Represents a product in an order, including its quantity and price
 * when it was added. Later price changes do not affect the order.
 *
 * Can only be created or updated through Order::addLine() to ensure
 * each product appears only once and all products use the same currency.
 *
 * Plain PHP: the Doctrine mapping lives in
 * src/Infrastructure/Doctrine/Mapping/Makamay.StockFlow.Domain.Order.OrderLine.dcm.xml.
 */
final class OrderLine
{
    private readonly string $id;

    private readonly Order $order;

    private readonly Product $product;

    private int $quantity;

    private readonly Money $unitPrice;

    /**
     * @throws InvalidArgumentException when the quantity is less than 1
     */
    public function __construct(OrderLineId $id, Order $order, Product $product, int $quantity)
    {
        self::assertPositive($quantity);

        $this->id = $id->value;
        $this->order = $order;
        $this->product = $product;
        $this->quantity = $quantity;
        $this->unitPrice = $product->price();
    }

    /**
     * @throws InvalidArgumentException when $quantity is less than 1
     */
    public function increaseQuantity(int $quantity): void
    {
        self::assertPositive($quantity);

        $this->quantity += $quantity;
    }

    public function id(): OrderLineId
    {
        return OrderLineId::fromString($this->id);
    }

    public function order(): Order
    {
        return $this->order;
    }

    public function product(): Product
    {
        return $this->product;
    }

    public function quantity(): int
    {
        return $this->quantity;
    }

    public function unitPrice(): Money
    {
        return $this->unitPrice;
    }

    /**
     * Unit price × quantity.
     */
    public function total(): Money
    {
        return new Money($this->unitPrice->amount * $this->quantity, $this->unitPrice->currency);
    }

    private static function assertPositive(int $quantity): void
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('The quantity must be at least 1.');
        }
    }
}
