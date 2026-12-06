<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\UnencryptedToken;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;

/**
 * POST /v1/login through the full app and the test database.
 */
final class LoginTest extends DatabaseHttpTestCase
{
    #[Test]
    public function it_returns_an_access_token_and_a_refresh_token_for_the_registered_user(): void
    {
        $body = self::registerBody();
        $userId = self::idOf($this->postCreated('/v1/register', $body));

        $response = $this->logIn($body['email'], $body['password']);

        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
        $data = $this->decodeJsonResponse($response);
        self::assertSame('Bearer', $data['tokenType'] ?? null);
        self::assertSame(900, $data['expiresIn'] ?? null);

        $accessToken = $data['accessToken'] ?? null;
        self::assertIsString($accessToken);
        self::assertNotEmpty($accessToken);

        /** @var Configuration $jwt */
        $jwt = $this->app->getContainer()->get(Configuration::class);
        $token = $jwt->parser()->parse($accessToken);
        self::assertInstanceOf(UnencryptedToken::class, $token);
        self::assertSame($userId, $token->claims()->get('sub'));
        self::assertSame('customer', $token->claims()->get('role'));

        // The refresh token is random; only its SHA-256 hash is stored.
        $refreshToken = $data['refreshToken'] ?? null;
        self::assertIsString($refreshToken);
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $refreshToken);
        self::assertSame(
            [['user_id' => $userId, 'token_hash' => hash('sha256', $refreshToken), 'revoked_at' => null]],
            $this->connection->fetchAllAssociative('SELECT user_id, token_hash, revoked_at FROM refresh_tokens'),
        );
    }

    #[Test]
    public function a_wrong_password_and_an_unknown_email_get_the_same_401(): void
    {
        $body = $this->registerUser();

        $wrongPassword = $this->logIn($body['email'], 'Wrong1234');
        $unknownEmail = $this->logIn('nobody@example.com', $body['password']);

        foreach ([$wrongPassword, $unknownEmail] as $response) {
            self::assertSame(401, $response->getStatusCode());
            self::assertSame('Bearer', $response->getHeaderLine('WWW-Authenticate'));
            $data = $this->decodeJsonResponse($response);
            self::assertSame('The email or password is wrong.', $data['detail'] ?? null);
        }

        self::assertSame((string) $wrongPassword->getBody(), (string) $unknownEmail->getBody());
    }

    #[Test]
    public function it_rejects_an_invalid_body_with_422(): void
    {
        $response = $this->app->handle($this->createRequest('POST', '/v1/login', ['email' => 'not-an-email']));

        self::assertSame(422, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame([
            'email' => ['"not-an-email" is not a valid email address.'],
            'password' => ['This field is required.'],
        ], $data['errors'] ?? null);
    }

    #[Test]
    public function a_hash_made_with_older_settings_is_replaced_at_login(): void
    {
        $body = $this->registerUser();

        // As if the user had registered when bcrypt was used.
        $this->connection->executeStatement(
            'UPDATE users SET password_hash = ? WHERE email = ?',
            [password_hash($body['password'], PASSWORD_BCRYPT), $body['email']],
        );
        $this->entityManager->clear();

        $response = $this->logIn($body['email'], $body['password']);

        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $hash = $this->connection->fetchOne('SELECT password_hash FROM users WHERE email = ?', [$body['email']]);
        self::assertIsString($hash);
        self::assertStringStartsWith('$argon2id$', $hash);
        self::assertTrue(password_verify($body['password'], $hash));
    }

    private function logIn(string $email, string $password): ResponseInterface
    {
        return $this->app->handle($this->createRequest('POST', '/v1/login', ['email' => $email, 'password' => $password]));
    }
}
