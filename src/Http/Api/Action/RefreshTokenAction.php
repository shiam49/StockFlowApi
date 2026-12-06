<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\User\RefreshAccessToken;
use Makamay\StockFlow\Http\Api\Request\RefreshTokenRequest;
use Makamay\StockFlow\Http\Api\Response\AccessTokenResponse;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * POST /v1/token/refresh. Body: {"refreshToken": "..."}.
 *
 * Success: 200 with a new access token and a new refresh token; the old
 * refresh token can't be used again.
 * Errors: 422 for an invalid body, 401 for an unknown, expired, used or revoked token.
 */
final readonly class RefreshTokenAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private RefreshAccessToken $refreshAccessToken,
    ) {}

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $input = RefreshTokenRequest::fromParsedBody($request->getParsedBody());

        $tokens = $this->refreshAccessToken->handle($input->refreshToken);

        // Tokens must not be stored by browsers or proxies (RFC 6749, 5.1).
        return $this->json
            ->write($response, AccessTokenResponse::fromAuthTokens($tokens))
            ->withHeader('Cache-Control', 'no-store');
    }
}
