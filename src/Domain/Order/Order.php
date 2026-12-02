<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Order;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use DomainException;
use InvalidArgumentException;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Shared\Money;

/**
 * A customer's order: lines of products with quantities. New orders are
 * drafts; place() submits a draft. All lines use the order's currency; the
 * total is calculated from the lines, so it can never disagree with them.
 *
 * The lines are kept in a Doctrine Collection (doctrine/collections, a small
 * library that Doctrine needs to load the lines with the order); otherwise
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
     * Adds units of a product at its current price. If the product is
     * already on the order, that line's quantity goes up instead (one line
     * per product; it keeps the price it was first added at).
     *
     * @throws ProductCannotBeOrderedException when the product is inactive or priced in another currency
     * @throws InvalidArgumentException       when the quantity is less than 1
     */
    public function addLine(Product $product, int $quantity): OrderLine
    {
        if (!$product->isActive()) {
            throw ProductCannotBeOrderedException::inactive($product);
        }

        if ($product->price()->currency !== $this->currency) {
            throw ProductCannotBeOrderedException::otherCurrency($product, $this->currency);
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

    /**
     * Whether place() accepts this order: only drafts can be placed.
     */
    public function canBePlaced(): bool
    {
        return $this->status === OrderStatus::Draft;
    }

    /**
     * Submits the draft. Reserving the stock for its lines is the caller's
     * job (the PlaceOrder use case), in the same transaction.
     *
     * @throws DomainException when the order is not a draft
     */
    public function place(): void
    {
        if (!$this->canBePlaced()) {
            throw new DomainException(sprintf(
                'Only a draft order can be placed; this order is %s.',
                $this->status->value,
            ));
        }

        $this->status = OrderStatus::Placed;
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
