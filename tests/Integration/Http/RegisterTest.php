<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use Faker\Factory;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;

/**
 * Test POST /v1/register through the full app and test database.
 */
final class RegisterTest extends DatabaseHttpTestCase
{
    // Follows the password rules; the tests only need a valid one.
    private const string PASSWORD = 'Secret123';

    #[Test]
    public function it_registers_a_customer_with_a_hashed_password(): void
    {
        $body = self::registerBody();

        $response = $this->register($body);

        self::assertSame(201, $response->getStatusCode(), (string) $response->getBody());
        $data = $this->decodeJsonResponse($response);

        $id = self::idOf($data);
        $customerId = $data['customerId'] ?? null;
        self::assertIsString($customerId);
        self::assertSame(['id' => $id, 'email' => $body['email'], 'role' => 'customer', 'customerId' => $customerId], $data);

        $user = $this->connection->fetchAssociative('SELECT customer_id, email, role, password_hash FROM users WHERE id = ?', [$id]);
        self::assertIsArray($user);
        self::assertSame($customerId, $user['customer_id']);
        self::assertSame($body['email'], $user['email']);
        self::assertSame('customer', $user['role']);
        self::assertIsString($user['password_hash']);
        self::assertTrue(password_verify(self::PASSWORD, $user['password_hash']));

        self::assertSame(
            ['name' => $body['name'], 'email' => $body['email']],
            $this->connection->fetchAssociative('SELECT name, email FROM customers WHERE id = ?', [$customerId]),
        );
    }

    #[Test]
    public function it_rejects_a_weak_password_with_422_and_saves_nothing(): void
    {
        $response = $this->register(self::registerBody(['password' => 'secret']));

        self::assertSame(422, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame([
            'password' => ['The password must be 8 to 128 characters long and contain at least one uppercase letter, one lowercase letter and one digit.'],
        ], $data['errors'] ?? null);

        self::assertSame(0, $this->connection->fetchOne('SELECT COUNT(*) FROM users'));
        self::assertSame(0, $this->connection->fetchOne('SELECT COUNT(*) FROM customers'));
    }

    #[Test]
    public function it_rejects_an_email_that_is_already_registered_with_409(): void
    {
        $body = self::registerBody();
        $this->postCreated('/v1/register', $body);

        // Same address in capitals. The failing request is the test's last (see DatabaseHttpTestCase).
        $response = $this->register(self::registerBody(['email' => strtoupper($body['email'])]));

        self::assertSame(409, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame(sprintf('The email "%s" is already registered.', $body['email']), $data['detail'] ?? null);
        self::assertSame(1, $this->connection->fetchOne('SELECT COUNT(*) FROM users'));
    }

    #[Test]
    public function it_rejects_the_email_of_an_existing_customer_with_409(): void
    {
        $body = self::registerBody();
        $this->createCustomer($body['email']);

        $response = $this->register($body);

        self::assertSame(409, $response->getStatusCode());
        self::assertSame(0, $this->connection->fetchOne('SELECT COUNT(*) FROM users'));
    }

    /**
     * A valid POST /v1/register body with a random name and email.
     *
     * @param array<string, string> $changes fields that replace the generated ones
     *
     * @return array<string, string>
     */
    private static function registerBody(array $changes = []): array
    {
        $faker = Factory::create();

        return array_merge([
            'name' => $faker->name(),
            'email' => $faker->safeEmail(),
            'password' => self::PASSWORD,
        ], $changes);
    }

    /**
     * @param array<string, string> $body
     */
    private function register(array $body): ResponseInterface
    {
        return $this->app->handle($this->createRequest('POST', '/v1/register', $body));
    }
}
