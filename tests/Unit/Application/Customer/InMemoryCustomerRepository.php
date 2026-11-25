<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Customer;

use Makamay\StockFlow\Application\Customer\CustomerNotFoundException;
use Makamay\StockFlow\Application\Customer\CustomerRepositoryInterface;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;

/**
 * Keeps customers in an array, for unit tests of use cases.
 */
final class InMemoryCustomerRepository implements CustomerRepositoryInterface
{
    /** @var list<Customer> */
    public array $saved = [];

    public function save(Customer $customer): void
    {
        $this->saved[] = $customer;
    }

    public function get(CustomerId $id): Customer
    {
        foreach ($this->saved as $customer) {
            if ($customer->id()->value === $id->value) {
                return $customer;
            }
        }

        throw CustomerNotFoundException::withId($id);
    }

    public function existsWithEmail(Email $email): bool
    {
        foreach ($this->saved as $customer) {
            if ($customer->email()->value === $email->value) {
                return true;
            }
        }

        return false;
    }
}
