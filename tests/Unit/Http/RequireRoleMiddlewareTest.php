<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use LogicException;
use Makamay\StockFlow\Application\User\AuthenticatedUser;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\User\Role;
use Makamay\StockFlow\Domain\User\UserId;
use Makamay\StockFlow\Http\Api\Middleware\AuthenticationMiddleware;
use Makamay\StockFlow\Http\Api\Middleware\RequireRoleMiddleware;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Exception\HttpForbiddenException;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class RequireRoleMiddlewareTest extends TestCase
{
    #[Test]
    public function a_user_with_the_role_gets_through(): void
    {
        $response = (new RequireRoleMiddleware(Role::Admin))->process($this->requestFrom(Role::Admin), self::handler());

        self::assertSame(200, $response->getStatusCode());
    }

    #[Test]
    public function a_user_without_the_role_gets_403(): void
    {
        $this->expectException(HttpForbiddenException::class);
        $this->expectExceptionMessage('Only users with the admin role may do this.');

        (new RequireRoleMiddleware(Role::Admin))->process($this->requestFrom(Role::Customer), self::handler());
    }

    #[Test]
    public function without_authentication_first_it_is_a_programming_error(): void
    {
        $this->expectException(LogicException::class);

        (new RequireRoleMiddleware(Role::Admin))->process(
            (new ServerRequestFactory())->createServerRequest('POST', '/v1/products'),
            self::handler(),
        );
    }

    private function requestFrom(Role $role): ServerRequestInterface
    {
        return (new ServerRequestFactory())
            ->createServerRequest('POST', '/v1/products')
            ->withAttribute(AuthenticationMiddleware::ATTRIBUTE, match ($role) {
                Role::Admin => AuthenticatedUser::admin(UserId::generate()),
                Role::Customer => AuthenticatedUser::customer(UserId::generate(), CustomerId::generate()),
            });
    }

    private static function handler(): RequestHandlerInterface
    {
        return new readonly class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return (new ResponseFactory())->createResponse(200);
            }
        };
    }
}
