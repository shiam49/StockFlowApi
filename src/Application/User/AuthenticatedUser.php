<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\User\Role;
use Makamay\StockFlow\Domain\User\UserId;

/**
 * Identifies the user from the access token without querying the database.
 * Role changes take effect when a new token is issued (within 15 minutes).
 */
final readonly class AuthenticatedUser
{
    private function __construct(
        public UserId $id,
        public Role $role,
        public ?CustomerId $customerId,
    ) {}

    public static function admin(UserId $id): self
    {
        return new self($id, Role::Admin, null);
    }

    public static function customer(UserId $id, CustomerId $customerId): self
    {
        return new self($id, Role::Customer, $customerId);
    }

    public function hasRole(Role $role): bool
    {
        return $this->role === $role;
    }

    /**
     * Whether this user may see and change the data of that customer:
     * admins may for every customer, customers only for themselves.
     */
    public function mayActFor(CustomerId $customerId): bool
    {
        return $this->role === Role::Admin || $this->customerId?->value === $customerId->value;
    }
}
