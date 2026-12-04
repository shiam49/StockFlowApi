<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\User;

use Makamay\StockFlow\Application\User\UserRepositoryInterface;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\User\User;

/**
 * Keeps users in an array, for unit tests of use cases.
 */
final class InMemoryUserRepository implements UserRepositoryInterface
{
    /** @var list<User> */
    public array $saved = [];

    public function save(User $user): void
    {
        $this->saved[] = $user;
    }

    public function findByEmail(Email $email): ?User
    {
        foreach ($this->saved as $user) {
            if ($user->email()->value === $email->value) {
                return $user;
            }
        }

        return null;
    }

    public function existsWithEmail(Email $email): bool
    {
        return $this->findByEmail($email) !== null;
    }
}
