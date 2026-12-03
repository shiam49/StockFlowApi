<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use InvalidArgumentException;
use Makamay\StockFlow\Application\Customer\CustomerNotFoundException;
use Makamay\StockFlow\Application\Customer\CustomerRepositoryInterface;
use Makamay\StockFlow\Application\Product\ProductNotFoundException;
use Makamay\StockFlow\Application\Product\ProductRepositoryInterface;
use Makamay\StockFlow\Application\Transaction\ConflictingWriteException;
use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;
use Makamay\StockFlow\Domain\Order\ProductCannotBeOrderedException;

/**
 * Use case: create a draft order for a customer with its lines. The order
 * takes the currency of the first product found; every product must be
 * active and priced in that currency. Nothing is saved unless every line
 * can be added.
 *
 * With an Idempotency-Key, a repeated request returns the order the first
 * request created instead of creating another one. The key is saved in the
 * same transaction as the order, so either both exist or neither does.
 */
final readonly class CreateOrder
{
    public function __construct(
        private CustomerRepositoryInterface $customers,
        private ProductRepositoryInterface $products,
        private OrderRepositoryInterface $orders,
        private IdempotencyKeyRepositoryInterface $idempotencyKeys,
        private TransactionManager $transactions,
    ) {}

    /**
     * @param list<OrderLineInput> $lines          at least one
     * @param string|null          $idempotencyKey the client's key for this order, if it sent one
     *
     * @throws CustomerNotFoundException
     * @throws InvalidOrderLinesException    when a product doesn't exist or can't be ordered
     * @throws IdempotencyKeyReusedException when the key was used for a different request
     * @throws ConflictingWriteException     when a request with the same key is saved at the same moment
     * @throws InvalidArgumentException      when there are no lines or a quantity is less than 1
     */
    public function handle(CustomerId $customerId, array $lines, ?string $idempotencyKey = null): CreateOrderResult
    {
        if ($lines === []) {
            throw new InvalidArgumentException('An order needs at least one line.');
        }

        $requestHash = self::requestHash($customerId, $lines);

        return $this->transactions->transactional(function () use ($customerId, $lines, $idempotencyKey, $requestHash): CreateOrderResult {
            if ($idempotencyKey !== null) {
                $used = $this->idempotencyKeys->find($idempotencyKey);

                if ($used !== null) {
                    if (!$used->matches($requestHash)) {
                        throw IdempotencyKeyReusedException::withKey($idempotencyKey);
                    }

                    return new CreateOrderResult($used->order(), replayed: true);
                }
            }

            $order = $this->createOrder($customerId, $lines);
            $this->orders->save($order);

            // A second request with this key that is running right now can't
            // see this key yet; the database's unique index refuses the
            // later of the two (ConflictingWriteException).
            if ($idempotencyKey !== null) {
                $this->idempotencyKeys->save(new IdempotencyKey($idempotencyKey, $requestHash, $order));
            }

            return new CreateOrderResult($order, replayed: false);
        });
    }

    /**
     * @param list<OrderLineInput> $lines
     *
     * @throws CustomerNotFoundException
     * @throws InvalidOrderLinesException
     */
    private function createOrder(CustomerId $customerId, array $lines): Order
    {
        $customer = $this->customers->get($customerId);
        $order = null;
        $problems = [];

        foreach ($lines as $position => $line) {
            try {
                $product = $this->products->get($line->productId);
            } catch (ProductNotFoundException) {
                $problems[$position] = 'This product does not exist.';

                continue;
            }

            $order ??= new Order(OrderId::generate(), $customer, $product->price()->currency);

            // The Order decides which products can be ordered; its
            // message is reported on the line.
            try {
                $order->addLine($product, $line->quantity);
            } catch (ProductCannotBeOrderedException $exception) {
                $problems[$position] = $exception->getMessage();
            }
        }

        if ($order === null || $problems !== []) {
            throw InvalidOrderLinesException::withProblems($problems);
        }

        return $order;
    }

    /**
     * A fingerprint of what was asked for, so a key reused for a different
     * order is caught. Built from the parsed input, not the raw body, so
     * whitespace or key order in the JSON doesn't matter.
     *
     * @param list<OrderLineInput> $lines
     */
    private static function requestHash(CustomerId $customerId, array $lines): string
    {
        $request = [
            'customerId' => $customerId->value,
            'lines' => array_map(
                static fn(OrderLineInput $line): array => [$line->productId->value, $line->quantity],
                $lines,
            ),
        ];

        return hash('sha256', json_encode($request, JSON_THROW_ON_ERROR));
    }
}
