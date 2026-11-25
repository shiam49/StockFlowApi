<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Customer;

use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;

/**
 * Use case: create a customer with an email address no other customer has.
 */
final readonly class CreateCustomer
{
    public function __construct(
        private CustomerRepositoryInterface $customers,
        private TransactionManager $transactions,
    ) {}

    /**
     * @throws CustomerEmailAlreadyExistsException
     */
    public function handle(string $name, Email $email): Customer
    {
        return $this->transactions->transactional(function () use ($name, $email): Customer {

            if ($this->customers->existsWithEmail($email)) {
                throw CustomerEmailAlreadyExistsException::withEmail($email);
            }

            $customer = new Customer(CustomerId::generate(), $name, $email);
            $this->customers->save($customer);

            return $customer;
        });
    }
}
