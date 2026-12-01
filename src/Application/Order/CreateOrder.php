<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use InvalidArgumentException;
use Makamay\StockFlow\Application\Customer\CustomerNotFoundException;
use Makamay\StockFlow\Application\Customer\CustomerRepositoryInterface;
use Makamay\StockFlow\Application\Product\ProductNotFoundException;
use Makamay\StockFlow\Application\Product\ProductRepositoryInterface;
use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;
use Makamay\StockFlow\Domain\Order\ProductCannotBeOrderedException;

/**
 * Creates a draft order for a customer with the requested products.
 * The order uses the currency of the first product.
 * All products must be active and use the same currency.
 * The order is saved only if all products can be added successfully.
 */
final readonly class CreateOrder
{
    public function __construct(
        private CustomerRepositoryInterface $customers,
        private ProductRepositoryInterface $products,
        private OrderRepositoryInterface $orders,
        private TransactionManager $transactions,
    ) {}

    /**
     * @param list<OrderLineInput> $lines at least one
     *
     * @throws CustomerNotFoundException
     * @throws InvalidOrderLinesException when a product doesn't exist or can't be ordered
     * @throws InvalidArgumentException   when there are no lines or a quantity is less than 1
     */
    public function handle(CustomerId $customerId, array $lines): Order
    {
        if ($lines === []) {
            throw new InvalidArgumentException('An order needs at least one line.');
        }

        return $this->transactions->transactional(function () use ($customerId, $lines): Order {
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

            $this->orders->save($order);

            return $order;
        });
    }
}
