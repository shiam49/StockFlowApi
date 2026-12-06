<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\User\Password;
use Makamay\StockFlow\Domain\User\User;
use Makamay\StockFlow\Domain\User\UserId;

/**
 * Create a user with the admin role.
 */
final readonly class CreateAdmin
{
    public function __construct(
        private UserRepositoryInterface $users,
        private PasswordHasherInterface $passwordHasher,
        private TransactionManager $transactions,
    ) {}

    /**
     * @throws EmailAlreadyRegisteredException when a user already has this email
     */
    public function handle(Email $email, Password $password): User
    {
        // Hashing is slow on purpose, so it runs before the transaction.
        $passwordHash = $this->passwordHasher->hash($password->value);

        return $this->transactions->transactional(function () use ($email, $passwordHash): User {
            if ($this->users->existsWithEmail($email)) {
                throw EmailAlreadyRegisteredException::withEmail($email);
            }

            $admin = User::admin(UserId::generate(), $email, $passwordHash);
            $this->users->save($admin);

            return $admin;
        });
    }
}
