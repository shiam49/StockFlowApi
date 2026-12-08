<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Request;

use LogicException;
use Makamay\StockFlow\Application\User\AuthenticatedUser;
use Makamay\StockFlow\Http\Api\Middleware\AuthenticationMiddleware;
use Psr\Http\Message\ServerRequestInterface;

/**
 * The caller that AuthenticationMiddleware stored in the request.
 */
final class AuthenticatedUserFromRequest
{
    /**
     * @throws LogicException when the route has no AuthenticationMiddleware
     *                        (a programming error, so a 500, not a 401)
     */
    public static function read(ServerRequestInterface $request): AuthenticatedUser
    {
        $user = $request->getAttribute(AuthenticationMiddleware::ATTRIBUTE);

        if (!$user instanceof AuthenticatedUser) {
            throw new LogicException('This route needs AuthenticationMiddleware.');
        }

        return $user;
    }
}
