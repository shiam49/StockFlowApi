<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use Makamay\StockFlow\Domain\Product\ProductId;
use PHPUnit\Framework\Attributes\Test;

/**
 * DELETE /v1/products/{id} (soft delete) and POST /v1/products/{id}/activate
 * through the full app, against the test database.
 */
final class ProductDeleteTest extends DatabaseHttpTestCase
{
    #[Test]
    public function delete_deactivates_the_product_and_returns_204(): void
    {
        $id = $this->createProduct();

        $response = $this->app->handle($this->createRequest('DELETE', '/v1/products/' . $id));

        self::assertSame(204, $response->getStatusCode());
        self::assertSame('', (string) $response->getBody());
        self::assertSame(0, $this->connection->fetchOne('SELECT active FROM products WHERE id = ?', [$id]));
    }

    #[Test]
    public function a_deleted_product_can_still_be_read_and_listed_as_inactive(): void
    {
        $id = $this->createProduct();
        $this->app->handle($this->createRequest('DELETE', '/v1/products/' . $id));

        $product = $this->decodeJsonResponse($this->app->handle($this->createRequest('GET', '/v1/products/' . $id)));
        self::assertFalse($product['active'] ?? null);

        $list = $this->decodeJsonResponse($this->app->handle($this->createRequest('GET', '/v1/products?active=false')));
        self::assertSame(['data' => [$product], 'nextCursor' => null], $list);
    }

    #[Test]
    public function deleting_twice_returns_204_again(): void
    {
        $id = $this->createProduct();
        $this->app->handle($this->createRequest('DELETE', '/v1/products/' . $id));

        $response = $this->app->handle($this->createRequest('DELETE', '/v1/products/' . $id));

        self::assertSame(204, $response->getStatusCode());
    }

    #[Test]
    public function ids_that_are_not_uuids_return_404(): void
    {
        self::assertSame(404, $this->app->handle($this->createRequest('DELETE', '/v1/products/abc'))->getStatusCode());
    }

    #[Test]
    public function deleting_an_unknown_product_returns_404(): void
    {
        $id = ProductId::generate()->value;

        $response = $this->app->handle($this->createRequest('DELETE', '/v1/products/' . $id));

        self::assertSame(404, $response->getStatusCode());
        self::assertSame(sprintf('Product "%s" was not found.', $id), $this->decodeJsonResponse($response)['detail'] ?? null);
    }

    /**
     * Creates a product (and its category) through the API and returns its ID.
     */
    private function createProduct(): string
    {
        $category = $this->decodeJsonResponse(
            $this->app->handle($this->createRequest('POST', '/v1/categories', ['name' => 'Clothing'])),
        );

        $response = $this->app->handle($this->createRequest('POST', '/v1/products', [
            'sku' => 'TSH-BLK-M',
            'name' => 'Black T-shirt, size M',
            'price' => ['amount' => 1999, 'currency' => 'EUR'],
            'categoryId' => $category['id'] ?? null,
        ]));
        self::assertSame(201, $response->getStatusCode());

        $id = $this->decodeJsonResponse($response)['id'] ?? null;
        self::assertIsString($id);

        return $id;
    }
}
