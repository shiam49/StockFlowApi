<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

/**
 * A token used to authenticate users.
 * Sent as "Authorization: Bearer <value>".
 */
final readonly class AccessToken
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
