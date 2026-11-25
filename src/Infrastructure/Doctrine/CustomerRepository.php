<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Makamay\StockFlow\Application\Customer\CustomerNotFoundException;
use Makamay\StockFlow\Application\Customer\CustomerRepositoryInterface;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;

final readonly class CustomerRepository implements CustomerRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function save(Customer $customer): void
    {
        $this->entityManager->persist($customer);
    }

    public function get(CustomerId $id): Customer
    {
        return $this->entityManager->find(Customer::class, $id->value)
            ?? throw CustomerNotFoundException::withId($id);
    }

    public function existsWithEmail(Email $email): bool
    {
        // Email values are always lowercase, so a plain comparison is enough.
        return $this->entityManager->getRepository(Customer::class)->count(['email' => $email->value]) > 0;
    }
}
