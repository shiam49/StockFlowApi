<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

/**
 * Checks access tokens and says who they belong to.
 */
interface AccessTokenVerifierInterface
{
    /**
     * @throws InvalidAccessTokenException when the token is malformed, forged or expired
     */
    public function verify(string $accessToken): AuthenticatedUser;
}
