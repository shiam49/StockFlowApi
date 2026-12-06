<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

use Makamay\StockFlow\Domain\User\User;

/**
 * Creates access tokens for logged-in users.
 * Infrastructure provides the implementation (JWT).
 */
interface AccessTokenIssuerInterface
{
    public function issue(User $user): AccessTokenDto;
}
