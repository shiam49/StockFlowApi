<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Product\ProductId;
use PHPUnit\Framework\Attributes\Test;

/**
 * PATCH /v1/products/{id} through the full app, against the test database.
 */
final class UpdateProductTest extends DatabaseHttpTestCase
{
    #[Test]
    public function it_changes_only_the_fields_sent(): void
    {
        $product = $this->createProduct();
        $id = self::stringField($product, 'id');

        $response = $this->patch($id, ['price' => ['amount' => 1499, 'currency' => 'EUR']]);

        self::assertSame(200, $response['status']);
        // Only the price changed; everything else is as created (same key order).
        $expected = $product;
        $expected['price'] = ['amount' => 1499, 'currency' => 'EUR'];
        self::assertSame($expected, $response['body']);

        self::assertSame(
            ['name' => 'Black T-shirt, size M', 'price_amount' => 1499, 'price_currency' => 'EUR'],
            $this->connection->fetchAssociative('SELECT name, price_amount, price_currency FROM products WHERE id = ?', [$id]),
        );
    }

    #[Test]
    public function it_renames_and_moves_the_product_to_another_category(): void
    {
        $id = self::stringField($this->createProduct(), 'id');
        $sale = $this->createCategory('Sale');

        $response = $this->patch($id, ['name' => ' Black T-shirt (sale) ', 'categoryId' => $sale]);

        self::assertSame(200, $response['status']);
        self::assertSame('Black T-shirt (sale)', $response['body']['name'] ?? null);
        self::assertSame($sale, $response['body']['categoryId'] ?? null);
        self::assertSame($sale, $this->connection->fetchOne('SELECT category_id FROM products WHERE id = ?', [$id]));
    }

    #[Test]
    public function an_unknown_product_returns_404(): void
    {
        $id = ProductId::generate()->value;

        $response = $this->patch($id, ['name' => 'Anything']);

        self::assertSame(404, $response['status']);
        self::assertSame(sprintf('Product "%s" was not found.', $id), $response['body']['detail'] ?? null);
    }

    #[Test]
    public function an_id_that_is_not_a_uuid_returns_404_even_with_an_invalid_body(): void
    {
        $response = $this->patch('abc', []);

        self::assertSame(404, $response['status']);
    }

    #[Test]
    public function an_invalid_body_returns_422_and_changes_nothing(): void
    {
        $id = self::stringField($this->createProduct(), 'id');

        $response = $this->patch($id, ['sku' => 'NEW-SKU', 'name' => null]);

        self::assertSame(422, $response['status']);
        self::assertSame([
            'sku' => ["This field can't be changed."],
            'name' => ['This field must not be null.'],
        ], $response['body']['errors'] ?? null);
        self::assertSame('Black T-shirt, size M', $this->connection->fetchOne('SELECT name FROM products WHERE id = ?', [$id]));
    }

    #[Test]
    public function an_empty_body_returns_422(): void
    {
        $id = self::stringField($this->createProduct(), 'id');

        $response = $this->patch($id, []);

        self::assertSame(422, $response['status']);
        self::assertSame(['body' => ['Send at least one of: name, price, categoryId.']], $response['body']['errors'] ?? null);
    }

    #[Test]
    public function an_unknown_category_returns_422(): void
    {
        $id = self::stringField($this->createProduct(), 'id');

        // The failing request is the test's last (see DatabaseHttpTestCase).
        $response = $this->patch($id, ['categoryId' => CategoryId::generate()->value]);

        self::assertSame(422, $response['status']);
        self::assertSame(['categoryId' => ['This category does not exist.']], $response['body']['errors'] ?? null);
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array{status: int, body: array<mixed>}
     */
    private function patch(string $id, array $body): array
    {
        $response = $this->app->handle($this->createRequest('PATCH', '/v1/products/' . $id, $body));

        return ['status' => $response->getStatusCode(), 'body' => $this->decodeJsonResponse($response)];
    }

    /**
     * Creates a product (and its category) through the API and returns the response body.
     *
     * @return array<mixed>
     */
    private function createProduct(): array
    {
        $response = $this->app->handle($this->createRequest('POST', '/v1/products', [
            'sku' => 'TSH-BLK-M',
            'name' => 'Black T-shirt, size M',
            'price' => ['amount' => 1999, 'currency' => 'EUR'],
            'categoryId' => $this->createCategory('Clothing'),
        ]));
        self::assertSame(201, $response->getStatusCode());

        return $this->decodeJsonResponse($response);
    }

    private function createCategory(string $name): string
    {
        $response = $this->app->handle($this->createRequest('POST', '/v1/categories', ['name' => $name]));
        self::assertSame(201, $response->getStatusCode());

        return self::stringField($this->decodeJsonResponse($response), 'id');
    }

    /**
     * @param array<mixed> $data
     */
    private static function stringField(array $data, string $field): string
    {
        $value = $data[$field] ?? null;
        self::assertIsString($value);

        return $value;
    }
}
