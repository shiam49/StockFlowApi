<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * POST /v1/categories through the full app, against the test database.
 */
final class CreateCategoryTest extends DatabaseHttpTestCase
{
    #[Test]
    public function it_creates_a_category(): void
    {
        $response = $this->app->handle($this->createRequest('POST', '/v1/categories', ['name' => '  Office supplies ']));

        self::assertSame(201, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);

        $id = $data['id'] ?? null;
        self::assertIsString($id);
        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $id);
        self::assertSame('Office supplies', $data['name'] ?? null);

        self::assertSame(
            'Office supplies',
            $this->connection->fetchOne('SELECT name FROM categories WHERE id = ?', [$id]),
        );
    }

    #[Test]
    #[DataProvider('invalidBodies')]
    public function it_rejects_an_invalid_body_with_422_and_saves_nothing(mixed $body, string $error): void
    {
        $request = $this->createRequest('POST', '/v1/categories', is_array($body) ? $body : null);

        $response = $this->app->handle($request);

        self::assertSame(422, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame('The request body is invalid.', $data['detail'] ?? null);
        self::assertSame(['name' => [$error]], $data['errors'] ?? null);

        self::assertSame(0, $this->connection->fetchOne('SELECT COUNT(*) FROM categories'));
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function invalidBodies(): iterable
    {
        yield 'no body' => [null, 'This field is required.'];
        yield 'name missing' => [['label' => 'Office supplies'], 'This field is required.'];
        yield 'name not a string' => [['name' => 42], 'This field must be a string.'];
        yield 'name only spaces' => [['name' => '   '], 'This field must not be empty.'];
        yield 'name too long' => [['name' => str_repeat('a', 101)], 'This field must not be longer than 100 characters.'];
    }

    #[Test]
    public function it_rejects_a_name_that_is_already_taken_with_409(): void
    {
        $this->app->handle($this->createRequest('POST', '/v1/categories', ['name' => 'Office supplies']));

        // Case-insensitive: the second request is the test's last (see DatabaseHttpTestCase).
        $response = $this->app->handle($this->createRequest('POST', '/v1/categories', ['name' => 'OFFICE SUPPLIES']));

        self::assertSame(409, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame('A category named "OFFICE SUPPLIES" already exists.', $data['detail'] ?? null);
    }
}
