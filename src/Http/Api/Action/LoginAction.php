<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\User\LogInUser;
use Makamay\StockFlow\Http\Api\Request\LoginRequest;
use Makamay\StockFlow\Http\Api\Response\AccessTokenResponse;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * POST /v1/login. Body: see LoginRequest.
 *
 * Success: 200 with an access token and a refresh token (see AccessTokenResponse).
 * Errors: 422 for an invalid body, 401 for a wrong email or password.
 */
final readonly class LoginAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private LogInUser $logInUser,
    ) {}

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $input = LoginRequest::fromParsedBody($request->getParsedBody());

        $tokens = $this->logInUser->handle($input->email, $input->password);

        // Tokens must not be stored by browsers or proxies (RFC 6749, 5.1).
        return $this->json
            ->write($response, AccessTokenResponse::fromAuthTokens($tokens))
            ->withHeader('Cache-Control', 'no-store');
    }
}
