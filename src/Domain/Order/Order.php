<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Order;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use InvalidArgumentException;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Shared\Money;

/**
 * Represents a customer's order, containing products and their quantities.
 * New orders start as drafts. All products use the same currency as the
 * order and the total is calculated from the order lines.
 *
 * The lines are kept in a Doctrine Collection (doctrine/collections, a small
 * library) which store and manage the order lines
 * this is plain PHP. The mapping lives in
 * src/Infrastructure/Doctrine/Mapping/Makamay.StockFlow.Domain.Order.Order.dcm.xml.
 */
final class Order
{
    private readonly string $id;

    private readonly Customer $customer;

    private readonly string $currency;

    private OrderStatus $status;

    private readonly DateTimeImmutable $createdAt;

    /** @var Collection<int, OrderLine> */
    private Collection $lines;

    /**
     * @param string $currency ISO 4217 code, e.g. "EUR"; every line must use it
     *
     * @throws InvalidArgumentException when the currency code is invalid
     */
    public function __construct(OrderId $id, Customer $customer, string $currency)
    {
        // Money checks the currency code.
        $this->currency = (new Money(0, $currency))->currency;
        $this->id = $id->value;
        $this->customer = $customer;
        $this->status = OrderStatus::Draft;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->lines = new ArrayCollection();
    }

    /**
     * Adds a product to the order. If it already exists, increases its quantity.
     * The price from the first time it was added remains unchanged.
     *
     * @throws InvalidArgumentException when the quantity is less than 1, the
     *                                  product is inactive or priced in another currency
     */
    public function addLine(Product $product, int $quantity): OrderLine
    {
        if (!$product->isActive()) {
            throw new InvalidArgumentException(sprintf('Product "%s" is not available.', $product->sku()->value));
        }

        if ($product->price()->currency !== $this->currency) {
            throw new InvalidArgumentException(sprintf(
                'Product "%s" is priced in %s, but the order is in %s.',
                $product->sku()->value,
                $product->price()->currency,
                $this->currency,
            ));
        }

        $line = $this->lineFor($product);

        if ($line !== null) {
            $line->increaseQuantity($quantity);

            return $line;
        }

        $line = new OrderLine(OrderLineId::generate(), $this, $product, $quantity);
        $this->lines->add($line);

        return $line;
    }

    public function id(): OrderId
    {
        return OrderId::fromString($this->id);
    }

    public function customer(): Customer
    {
        return $this->customer;
    }

    public function currency(): string
    {
        return $this->currency;
    }

    public function status(): OrderStatus
    {
        return $this->status;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @return list<OrderLine> in the order they were added
     */
    public function lines(): array
    {
        return array_values($this->lines->toArray());
    }

    /**
     * The sum of all line totals; 0 for an order without lines.
     */
    public function total(): Money
    {
        $amount = 0;

        foreach ($this->lines as $line) {
            $amount += $line->total()->amount;
        }

        return new Money($amount, $this->currency);
    }

    private function lineFor(Product $product): ?OrderLine
    {
        foreach ($this->lines as $line) {
            if ($line->product()->id()->value === $product->id()->value) {
                return $line;
            }
        }

        return null;
    }
}
