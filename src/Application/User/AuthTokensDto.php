<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

/**
 * What a login or a refresh gives the client: a short-lived access token
 * for requests, and a refresh token to get the next access token.
 */
final readonly class AuthTokensDto
{
    /**
     * @param non-empty-string $refreshToken
     */
    public function __construct(
        public AccessTokenDto $accessToken,
        public string $refreshToken,
    ) {}
}
