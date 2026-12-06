<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;

/**
 * Test POST /v1/logout through the full app and test database.
 */
final class LogoutTest extends DatabaseHttpTestCase
{
    #[Test]
    public function after_logout_the_refresh_token_no_longer_works(): void
    {
        $tokens = $this->logInAs($this->registerUser());
        $refreshToken = $tokens['refreshToken'] ?? null;
        self::assertIsString($refreshToken);

        $response = $this->logOut($refreshToken);

        self::assertSame(204, $response->getStatusCode());
        self::assertSame('', (string) $response->getBody());
        self::assertSame(0, $this->connection->fetchOne('SELECT COUNT(*) FROM refresh_tokens WHERE revoked_at IS NULL'));

        $refresh = $this->app->handle($this->createRequest('POST', '/v1/token/refresh', ['refreshToken' => $refreshToken]));
        self::assertSame(401, $refresh->getStatusCode());
    }

    #[Test]
    public function logging_out_keeps_other_logins_of_the_same_user(): void
    {
        $registered = $this->registerUser();
        $phone = $this->logInAs($registered);
        $laptop = $this->logInAs($registered);
        self::assertIsString($phone['refreshToken'] ?? null);
        self::assertIsString($laptop['refreshToken'] ?? null);

        $this->logOut($phone['refreshToken']);

        $refresh = $this->app->handle($this->createRequest('POST', '/v1/token/refresh', ['refreshToken' => $laptop['refreshToken']]));
        self::assertSame(200, $refresh->getStatusCode());
    }

    #[Test]
    public function an_unknown_token_also_gets_204(): void
    {
        self::assertSame(204, $this->logOut(bin2hex(random_bytes(32)))->getStatusCode());
    }

    private function logOut(string $refreshToken): ResponseInterface
    {
        return $this->app->handle($this->createRequest('POST', '/v1/logout', ['refreshToken' => $refreshToken]));
    }
}
