<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

use Makamay\StockFlow\Application\Customer\CustomerRepositoryInterface;
use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\User\Password;
use Makamay\StockFlow\Domain\User\User;
use Makamay\StockFlow\Domain\User\UserId;

/**
 * Registers a customer and their user account in one transaction.
 * Both are created, or neither is saved.
 */
final readonly class RegisterUser
{
    public function __construct(
        private UserRepositoryInterface $users,
        private CustomerRepositoryInterface $customers,
        private PasswordHasherInterface $passwordHasher,
        private TransactionManager $transactions,
    ) {}

    /**
     * @throws EmailAlreadyRegisteredException
     */
    public function handle(string $name, Email $email, Password $password): User
    {
        $passwordHash = $this->passwordHasher->hash($password);

        return $this->transactions->transactional(function () use ($name, $email, $passwordHash): User {
            
            if ($this->users->existsWithEmail($email) || $this->customers->existsWithEmail($email)) {
                throw EmailAlreadyRegisteredException::withEmail($email);
            }

            $customer = new Customer(CustomerId::generate(), $name, $email);
            $user = User::forCustomer(UserId::generate(), $customer, $passwordHash);

            $this->customers->save($customer);
            $this->users->save($user);

            return $user;
        });
    }
}
