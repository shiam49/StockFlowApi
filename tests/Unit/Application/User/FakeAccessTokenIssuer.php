<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\User;

use Makamay\StockFlow\Application\User\AccessTokenDto;
use Makamay\StockFlow\Application\User\AccessTokenIssuerInterface;
use Makamay\StockFlow\Domain\User\User;

/**
 * Returns "token-for-<user ID>", for unit tests. JwtAccessTokenIssuerTest
 * covers the real tokens.
 */
final readonly class FakeAccessTokenIssuer implements AccessTokenIssuerInterface
{
    public const int TTL_SECONDS = 900;

    public function issue(User $user): AccessTokenDto
    {
        return new AccessTokenDto('token-for-' . $user->id()->value, self::TTL_SECONDS);
    }
}
