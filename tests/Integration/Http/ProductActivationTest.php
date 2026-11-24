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
        $id = self::idOf($this->createProduct());
        $this->app->handle($this->createRequest('DELETE', '/v1/products/' . $id));

        $response = $this->app->handle($this->createRequest('POST', '/v1/products/' . $id . '/activate'));

        self::assertSame(200, $response->getStatusCode());
        self::assertTrue($this->decodeJsonResponse($response)['active'] ?? null);
        self::assertSame(1, $this->connection->fetchOne('SELECT active FROM products WHERE id = ?', [$id]));
    }

    #[Test]
    public function activating_an_active_product_returns_200_and_changes_nothing(): void
    {
        $id = self::idOf($this->createProduct());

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

    #[Test]
    public function reads_after_deleting_and_activating_return_the_new_state_not_the_cached_one(): void
    {
        $id = self::idOf($this->createProduct());
        $this->app->handle($this->createRequest('GET', '/v1/products/' . $id)); // fills the cache

        $this->app->handle($this->createRequest('DELETE', '/v1/products/' . $id));
        $afterDelete = $this->app->handle($this->createRequest('GET', '/v1/products/' . $id));
        self::assertFalse($this->decodeJsonResponse($afterDelete)['active'] ?? null);

        $this->app->handle($this->createRequest('POST', '/v1/products/' . $id . '/activate'));
        $afterActivate = $this->app->handle($this->createRequest('GET', '/v1/products/' . $id));
        self::assertTrue($this->decodeJsonResponse($afterActivate)['active'] ?? null);
    }
}
