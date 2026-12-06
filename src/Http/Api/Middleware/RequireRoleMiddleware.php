<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Middleware;

use LogicException;
use Makamay\StockFlow\Application\User\AuthenticatedUser;
use Makamay\StockFlow\Domain\User\Role;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Exception\HttpForbiddenException;

/**
 * Allows access only to users with the required role.
 * Returns 403 if the user is not allowed.
 *
 * AuthenticationMiddleware must run first.
 */
final readonly class RequireRoleMiddleware implements MiddlewareInterface
{
    public function __construct(
        private Role $role,
    ) {}

    /**
     * @throws HttpForbiddenException (403)
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $user = $request->getAttribute(AuthenticationMiddleware::ATTRIBUTE);

        // A wrongly built route group, not a client error: 500.
        if (!$user instanceof AuthenticatedUser) {
            throw new LogicException('RequireRoleMiddleware needs AuthenticationMiddleware to run first.');
        }

        if (!$user->hasRole($this->role)) {
            throw new HttpForbiddenException($request, sprintf('Only users with the %s role may do this.', $this->role->value));
        }

        return $handler->handle($request);
    }
}
