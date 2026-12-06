<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Response;

use Makamay\StockFlow\Application\User\AuthTokensDto;

/**
 * The JSON shape of a login or refresh result, as in OAuth 2.0 (RFC 6749):
 *
 *     {"accessToken": "eyJ...", "tokenType": "Bearer", "expiresIn": 900, "refreshToken": "9f2c..."}
 *
 * expiresIn is the access token's lifetime in seconds.
 */
final class AccessTokenResponse
{
    /**
     * @return array{accessToken: string, tokenType: string, expiresIn: int, refreshToken: string}
     */
    public static function fromAuthTokens(AuthTokensDto $tokens): array
    {
        return [
            'accessToken' => $tokens->accessToken->value,
            'tokenType' => 'Bearer',
            'expiresIn' => $tokens->accessToken->expiresInSeconds,
            'refreshToken' => $tokens->refreshToken,
        ];
    }
}
