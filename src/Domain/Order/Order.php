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
 * drafts. All lines use the order's currency; the total is calculated from
 * the lines, so it can never disagree with them.
 *
 * The status only changes through place(), pay(), ship() and cancel(); each
 * checks OrderStatus::canMoveTo(), so an order can't skip or go back a step.
 *
 * The lines are kept in a Doctrine Collection (doctrine/collections, a small
 * library that Doctrine needs to load the lines with the order); otherwise
 * this is plain PHP. The mapping lives in
 * src/Infrastructure/Doctrine/Mapping/Makamay.StockFlow.Domain.Order.Order.dcm.xml.
 */
final class Order
{
    public const int CANCEL_REASON_MAX_LENGTH = 500;

    // Stored as a string so Doctrine can map it with a built-in type;
    // id() returns it as a value object.
    private readonly string $id;

    private readonly Customer $customer;

    private readonly string $currency;

    private OrderStatus $status;

    private readonly DateTimeImmutable $createdAt;

    private ?string $cancelReason = null;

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
     * @throws DomainException                 when the order is not a draft any more
     * @throws ProductCannotBeOrderedException when the product is inactive or priced in another currency
     * @throws InvalidArgumentException       when the quantity is less than 1
     */
    public function addLine(Product $product, int $quantity): OrderLine
    {
        if ($this->status !== OrderStatus::Draft) {
            throw new DomainException(sprintf(
                'Lines can only be added to a draft order; this order is %s.',
                $this->status->value,
            ));
        }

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
     * Whether the order may move to this status now (see OrderStatus).
     */
    public function canMoveTo(OrderStatus $next): bool
    {
        return $this->status->canMoveTo($next);
    }

    /**
     * Submits the draft. Reserving the stock is the PlaceOrder use case's
     * job, in the same transaction.
     *
     * @throws DomainException when the order is not a draft
     */
    public function place(): void
    {
        $this->moveTo(OrderStatus::Placed);
    }

    /**
     * Records that the customer has paid.
     *
     * @throws DomainException when the order is not placed
     */
    public function pay(): void
    {
        $this->moveTo(OrderStatus::Paid);
    }

    /**
     * Records that the goods have left. Removing them from stock is the
     * ShipOrder use case's job, in the same transaction.
     *
     * @throws DomainException when the order is not paid
     */
    public function ship(): void
    {
        $this->moveTo(OrderStatus::Shipped);
    }

    /**
     * Stops the order. Releasing its reserved stock is the CancelOrder use
     * case's job, in the same transaction.
     *
     * @param string|null $reason why it was cancelled, if the client gave a reason
     *
     * @throws DomainException          when the order is shipped or already cancelled
     * @throws InvalidArgumentException when the reason is empty or longer than 500 characters
     */
    public function cancel(?string $reason = null): void
    {
        if ($reason !== null) {
            $reason = trim($reason);

            if ($reason === '' || mb_strlen($reason) > self::CANCEL_REASON_MAX_LENGTH) {
                throw new InvalidArgumentException(sprintf(
                    'The cancel reason must be 1 to %d characters.',
                    self::CANCEL_REASON_MAX_LENGTH,
                ));
            }
        }

        $this->moveTo(OrderStatus::Cancelled);
        $this->cancelReason = $reason;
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
     * Why the order was cancelled; null when it isn't cancelled or no reason was given.
     */
    public function cancelReason(): ?string
    {
        return $this->cancelReason;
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

    /**
     * @throws DomainException when OrderStatus doesn't allow the move
     */
    private function moveTo(OrderStatus $next): void
    {
        if (!$this->canMoveTo($next)) {
            throw new DomainException(sprintf(
                'This order can\'t be %s: it is %s.',
                $next->value,
                $this->status->value,
            ));
        }

        $this->status = $next;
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
