<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Middleware;

use Makamay\StockFlow\Application\User\AccessTokenVerifierInterface;
use Makamay\StockFlow\Application\User\AuthenticatedUser;
use Makamay\StockFlow\Application\User\InvalidAccessTokenException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Lets a request through only with a valid access token in the header
 * "Authorization: Bearer <token>". Without one: 401.
 *
 * Added to route groups in config/routes.php. The caller is stored in the
 * request attribute ATTRIBUTE, for RequireRoleMiddleware and actions.
 */
final readonly class AuthenticationMiddleware implements MiddlewareInterface
{
    public const string ATTRIBUTE = AuthenticatedUser::class;

    public function __construct(
        private AccessTokenVerifierInterface $accessTokens,
    ) {}

    /**
     * @throws InvalidAccessTokenException (401)
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (preg_match('/^Bearer +(\S+)$/i', $request->getHeaderLine('Authorization'), $matches) !== 1) {
            throw InvalidAccessTokenException::create();
        }

        $user = $this->accessTokens->verify($matches[1]);

        return $handler->handle($request->withAttribute(self::ATTRIBUTE, $user));
    }
}
