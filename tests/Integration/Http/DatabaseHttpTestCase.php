<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Faker\Factory;
use Makamay\StockFlow\Tests\Integration\Database\TestDatabase;
use Psr\Container\ContainerInterface;
use Slim\App;

/**
 * Base class for HTTP tests of endpoints that read or write the database.
 *
 * Before the first database test of a run, TestDatabase resets the schema
 * from the migrations. Each test gets one app, used for all its requests,
 * and runs inside a transaction on that app's database connection that is
 * rolled back afterwards. The use cases' own transactions become savepoints
 * inside it, so nothing is left behind for the next test.
 *
 * When a use case fails, Doctrine closes the EntityManager, so a failing
 * request should be the last request of a test.
 */
abstract class DatabaseHttpTestCase extends HttpTestCase
{
    // The password of users made by registerBody(); it follows the password rules.
    protected const string PASSWORD = 'Secret123';

    /** @var App<ContainerInterface> */
    protected App $app;

    /** The app's database connection, for checking what was saved. */
    protected Connection $connection;

    /**
     * The app's EntityManager. All requests of a test share it (in
     * production each request has its own), so after changing rows with
     * plain SQL, call clear() to make the next request read them again.
     */
    protected EntityManagerInterface $entityManager;

    public static function setUpBeforeClass(): void
    {
        TestDatabase::resetSchemaOnce();
    }

    protected function setUp(): void
    {
        $this->app = $this->createApp();

        /** @var EntityManagerInterface $entityManager */
        $entityManager = $this->app->getContainer()->get(EntityManagerInterface::class);

        $this->entityManager = $entityManager;
        $this->connection = $entityManager->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }
    }

    /**
     * Creates a category through the API and returns its ID.
     */
    protected function createCategory(string $name = 'Clothing'): string
    {
        return self::idOf($this->postCreated('/v1/categories', ['name' => $name]));
    }

    /**
     * Creates a customer through the API and returns its ID.
     * Email addresses are unique, so pass a different one for a second customer.
     */
    protected function createCustomer(string $email = 'ada@example.com'): string
    {
        return self::idOf($this->postCreated('/v1/customers', ['name' => 'Ada Lovelace', 'email' => $email]));
    }

    /**
     * A valid POST /v1/register body with a random name and email.
     *
     * @param array<string, string> $changes fields that replace the generated ones
     *
     * @return array<string, string>
     */
    protected static function registerBody(array $changes = []): array
    {
        $faker = Factory::create();

        return array_merge([
            'name' => $faker->name(),
            'email' => $faker->safeEmail(),
            'password' => self::PASSWORD,
        ], $changes);
    }

    /**
     * Registers a user (with a customer) through the API and returns the
     * body it was registered with, e.g. to log in with its email and password.
     *
     * @return array<string, string>
     */
    protected function registerUser(): array
    {
        $body = self::registerBody();
        $this->postCreated('/v1/register', $body);

        return $body;
    }

    /**
     * Logs in through the API with a body from registerUser(), checks it
     * answered 200 and returns the response body (accessToken, refreshToken, ...).
     *
     * @param array<string, string> $registered
     *
     * @return array<mixed>
     */
    protected function logInAs(array $registered): array
    {
        $response = $this->app->handle($this->createRequest('POST', '/v1/login', [
            'email' => $registered['email'],
            'password' => $registered['password'],
        ]));
        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        return $this->decodeJsonResponse($response);
    }

    /**
     * Creates a product through the API and returns the response body.
     * Without a category ID, a new "Clothing" category is created for it,
     * so in a test that needs several products, create the category once
     * and pass its ID (category names are unique).
     *
     * @return array<mixed>
     */
    protected function createProduct(string $sku = 'TSH-BLK-M', ?string $categoryId = null): array
    {
        return $this->postCreated('/v1/products', $this->productBody($sku, $categoryId));
    }

    /**
     * A valid POST /v1/products body: a black T-shirt for 19.99 EUR.
     * Without a category ID, a new "Clothing" category is created for it,
     * so in a test that needs several products, create the category once
     * and pass its ID (category names are unique).
     *
     * @return array<string, mixed>
     */
    protected function productBody(string $sku = 'TSH-BLK-M', ?string $categoryId = null): array
    {
        return [
            'sku' => $sku,
            'name' => 'Black T-shirt, size M',
            'price' => ['amount' => 1999, 'currency' => 'EUR'],
            'categoryId' => $categoryId ?? $this->createCategory(),
        ];
    }

    /**
     * Sends a POST with a JSON body, checks it answered 201 Created and
     * returns the response body.
     *
     * @param array<string, mixed> $body
     *
     * @return array<mixed>
     */
    protected function postCreated(string $uri, array $body): array
    {
        $response = $this->app->handle($this->createRequest('POST', $uri, $body));
        self::assertSame(201, $response->getStatusCode());

        return $this->decodeJsonResponse($response);
    }

    /**
     * The "id" of a decoded response body, checked to be a string.
     *
     * @param array<mixed> $data
     */
    protected static function idOf(array $data): string
    {
        $id = $data['id'] ?? null;
        self::assertIsString($id);

        return $id;
    }
}
