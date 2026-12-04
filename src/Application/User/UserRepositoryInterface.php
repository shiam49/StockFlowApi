<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\User\User;

/**
 * Stores and loads users.
 */
interface UserRepositoryInterface
{
    public function save(User $user): void;

    public function existsWithEmail(Email $email): bool;
}
