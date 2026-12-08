<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Application\User\AccessTokenVerifierInterface;
use Makamay\StockFlow\Application\User\AuthenticatedUser;
use Makamay\StockFlow\Application\User\InvalidAccessTokenException;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\User\Role;
use Makamay\StockFlow\Domain\User\UserId;
use Makamay\StockFlow\Http\Api\Middleware\AuthenticationMiddleware;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class AuthenticationMiddlewareTest extends TestCase
{
    private const string VALID_TOKEN = 'valid-token';

    #[Test]
    #[DataProvider('validHeaders')]
    public function a_valid_bearer_token_stores_the_user_and_passes_the_request_on(string $header): void
    {
        $handler = self::handler();

        $response = $this->middleware()->process($this->request($header), $handler);

        self::assertSame(200, $response->getStatusCode());
        $user = $handler->request?->getAttribute(AuthenticationMiddleware::ATTRIBUTE);
        self::assertInstanceOf(AuthenticatedUser::class, $user);
        self::assertSame(Role::Customer, $user->role);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function validHeaders(): iterable
    {
        yield 'usual' => ['Bearer ' . self::VALID_TOKEN];
        yield 'scheme in lowercase' => ['bearer ' . self::VALID_TOKEN];
    }

    #[Test]
    #[DataProvider('invalidHeaders')]
    public function a_missing_or_invalid_token_is_refused_before_the_action(string $header): void
    {
        $handler = self::handler();

        try {
            $this->middleware()->process($this->request($header), $handler);
            self::fail('Expected an InvalidAccessTokenException.');
        } catch (InvalidAccessTokenException) {
            self::assertNull($handler->request, 'The action must not run.');
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidHeaders(): iterable
    {
        yield 'no header' => [''];
        yield 'other scheme' => ['Basic ' . base64_encode('ada:secret')];
        yield 'no token' => ['Bearer '];
        yield 'token with a space' => ['Bearer valid token'];
        yield 'rejected by the verifier' => ['Bearer forged-token'];
    }

    private function middleware(): AuthenticationMiddleware
    {
        // Accepts only VALID_TOKEN, as a customer.
        $verifier = new readonly class implements AccessTokenVerifierInterface {
            public function verify(string $accessToken): AuthenticatedUser
            {
                if ($accessToken !== 'valid-token') {
                    throw InvalidAccessTokenException::create();
                }

                return AuthenticatedUser::customer(UserId::generate(), CustomerId::generate());
            }
        };

        return new AuthenticationMiddleware($verifier);
    }

    private function request(string $authorization): ServerRequestInterface
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/v1/orders');

        return $authorization === '' ? $request : $request->withHeader('Authorization', $authorization);
    }

    /**
     * Answers 200 and keeps the request it got in $request.
     *
     * @return RequestHandlerInterface&object{request: ?ServerRequestInterface}
     */
    private static function handler(): RequestHandlerInterface
    {
        return new class implements RequestHandlerInterface {
            public ?ServerRequestInterface $request = null;

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->request = $request;

                return (new ResponseFactory())->createResponse(200);
            }
        };
    }
}
