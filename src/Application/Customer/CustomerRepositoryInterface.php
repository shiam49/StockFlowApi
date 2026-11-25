<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Customer;

use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;

/**
 * Stores and loads customers
 */
interface CustomerRepositoryInterface
{
    public function save(Customer $customer): void;

    /**
     * @throws CustomerNotFoundException
     */
    public function get(CustomerId $id): Customer;

    public function existsWithEmail(Email $email): bool;
}
