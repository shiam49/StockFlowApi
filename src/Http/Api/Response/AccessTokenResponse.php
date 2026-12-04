<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Response;

use Makamay\StockFlow\Application\User\AccessToken;

/**
 * The JSON shape of a login result, as in OAuth 2.0 (RFC 6749):
 *
 *     {"accessToken": "eyJ...", "tokenType": "Bearer", "expiresIn": 900}
 */
final class AccessTokenResponse
{
    /**
     * @return array{accessToken: string, tokenType: string, expiresIn: int}
     */
    public static function fromAccessToken(AccessToken $token): array
    {
        return [
            'accessToken' => $token->value,
            'tokenType' => 'Bearer',
            'expiresIn' => $token->expiresInSeconds,
        ];
    }
}
