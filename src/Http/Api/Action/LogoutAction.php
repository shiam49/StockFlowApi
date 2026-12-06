<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\User\LogOutUser;
use Makamay\StockFlow\Http\Api\Request\RefreshTokenRequest;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * POST /v1/logout. Body: {"refreshToken": "..."}.
 *
 * Returns 204, even if the token is unknown.
 * Revokes all refresh tokens for that login.
 * Existing access tokens remain valid until they expire.
 * Invalid request bodies return 422.
 */
final readonly class LogoutAction
{
    public function __construct(
        private LogOutUser $logOutUser,
    ) {}

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $input = RefreshTokenRequest::fromParsedBody($request->getParsedBody());

        $this->logOutUser->handle($input->refreshToken);

        return $response->withStatus(204);
    }
}
