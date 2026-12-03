<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use PHPUnit\Framework\Attributes\Test;

/**
 * POST /v1/customers through the full app, against the test database.
 */
final class CreateCustomerTest extends DatabaseHttpTestCase
{
    #[Test]
    public function it_creates_a_customer(): void
    {
        $response = $this->app->handle($this->createRequest('POST', '/v1/customers', [
            'name' => ' Ada Lovelace ',
            'email' => 'Ada@Example.com',
        ]));

        self::assertSame(201, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);

        $id = self::idOf($data);
        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $id);
        self::assertSame(['id' => $id, 'name' => 'Ada Lovelace', 'email' => 'ada@example.com'], $data);

        self::assertSame(
            ['name' => 'Ada Lovelace', 'email' => 'ada@example.com'],
            $this->connection->fetchAssociative('SELECT name, email FROM customers WHERE id = ?', [$id]),
        );
    }

    #[Test]
    public function it_rejects_an_invalid_body_with_422_and_saves_nothing(): void
    {
        $response = $this->app->handle($this->createRequest('POST', '/v1/customers', [
            'email' => 'not-an-email',
        ]));

        self::assertSame(422, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame([
            'name' => ['This field is required.'],
            'email' => ['"not-an-email" is not a valid email address.'],
        ], $data['errors'] ?? null);

        self::assertSame(0, $this->connection->fetchOne('SELECT COUNT(*) FROM customers'));
    }

    #[Test]
    public function it_rejects_an_email_that_is_already_used_with_409(): void
    {
        $this->postCreated('/v1/customers', ['name' => 'Ada Lovelace', 'email' => 'ada@example.com']);

        // Other letter case, same address. The failing request is the test's last (see DatabaseHttpTestCase).
        $response = $this->app->handle($this->createRequest('POST', '/v1/customers', [
            'name' => 'Another Ada',
            'email' => 'ADA@EXAMPLE.COM',
        ]));

        self::assertSame(409, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame('A customer with email "ada@example.com" already exists.', $data['detail'] ?? null);
        self::assertSame(1, $this->connection->fetchOne('SELECT COUNT(*) FROM customers'));
    }
}
