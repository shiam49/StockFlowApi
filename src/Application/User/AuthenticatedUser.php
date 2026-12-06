<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

use Makamay\StockFlow\Domain\User\Role;
use Makamay\StockFlow\Domain\User\UserId;

/**
 * Who sent the request, as read from a valid access token.
 *
 * Built from the token alone, without a database query: a role change
 * takes effect when the user gets a new access token (at most 15 minutes).
 */
final readonly class AuthenticatedUser
{
    public function __construct(
        public UserId $id,
        public Role $role,
    ) {}

    public function hasRole(Role $role): bool
    {
        return $this->role === $role;
    }
}
