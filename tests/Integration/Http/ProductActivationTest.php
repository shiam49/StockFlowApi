<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use Makamay\StockFlow\Domain\Product\ProductId;
use PHPUnit\Framework\Attributes\Test;

/**
 * POST /v1/products/{id}/activate
 */
final class ProductActivationTest extends DatabaseHttpTestCase
{
    #[Test]
    public function activate_brings_a_deleted_product_back(): void
    {
        $id = $this->createProduct();
        $this->app->handle($this->createRequest('DELETE', '/v1/products/' . $id));

        $response = $this->app->handle($this->createRequest('POST', '/v1/products/' . $id . '/activate'));

        self::assertSame(200, $response->getStatusCode());
        self::assertTrue($this->decodeJsonResponse($response)['active'] ?? null);
        self::assertSame(1, $this->connection->fetchOne('SELECT active FROM products WHERE id = ?', [$id]));
    }

    #[Test]
    public function activating_an_active_product_returns_200_and_changes_nothing(): void
    {
        $id = $this->createProduct();

        $response = $this->app->handle($this->createRequest('POST', '/v1/products/' . $id . '/activate'));

        self::assertSame(200, $response->getStatusCode());
        self::assertTrue($this->decodeJsonResponse($response)['active'] ?? null);
    }

    #[Test]
    public function ids_that_are_not_uuids_return_404(): void
    {
        self::assertSame(404, $this->app->handle($this->createRequest('POST', '/v1/products/abc/activate'))->getStatusCode());
    }

    #[Test]
    public function activating_an_unknown_product_returns_404(): void
    {
        $id = ProductId::generate()->value;

        $response = $this->app->handle($this->createRequest('POST', '/v1/products/' . $id . '/activate'));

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
