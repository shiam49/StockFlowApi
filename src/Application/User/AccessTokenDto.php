<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

/**
 * A signed token that proves who the user is, sent with later requests
 * as "Authorization: Bearer <value>".
 */
final readonly class AccessTokenDto
{
    /**
     * @param non-empty-string $value
     * @param positive-int $expiresInSeconds how long the token is valid from now
     */
    public function __construct(
        public string $value,
        public int $expiresInSeconds,
    ) {}
}
