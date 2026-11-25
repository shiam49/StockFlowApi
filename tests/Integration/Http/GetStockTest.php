<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use Makamay\StockFlow\Domain\Product\ProductId;
use PHPUnit\Framework\Attributes\Test;

/**
 * GET /v1/products/{id}/stock through the full app, against the test database.
 */
final class GetStockTest extends DatabaseHttpTestCase
{
    #[Test]
    public function a_new_product_has_no_stock(): void
    {
        $productId = self::idOf($this->createProduct());

        $response = $this->app->handle($this->createRequest('GET', self::uri($productId)));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            ['productId' => $productId, 'onHand' => 0, 'reserved' => 0, 'available' => 0],
            $this->decodeJsonResponse($response),
        );
    }

    #[Test]
    public function it_shows_the_quantities_after_stock_movements(): void
    {
        $productId = self::idOf($this->createProduct());
        $movements = '/v1/products/' . $productId . '/stock-movements';
        $this->postCreated($movements, ['quantityChange' => 10, 'reason' => 'received']);
        $this->postCreated($movements, ['quantityChange' => -4, 'reason' => 'damaged']);

        $response = $this->app->handle($this->createRequest('GET', self::uri($productId)));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            ['productId' => $productId, 'onHand' => 6, 'reserved' => 0, 'available' => 6],
            $this->decodeJsonResponse($response),
        );
    }

    #[Test]
    public function it_returns_404_for_an_unknown_product(): void
    {
        $productId = ProductId::generate()->value;

        $response = $this->app->handle($this->createRequest('GET', self::uri($productId)));

        self::assertSame(404, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame(sprintf('No stock was found for product "%s".', $productId), $data['detail'] ?? null);
    }

    #[Test]
    public function it_returns_404_for_an_id_that_is_not_a_uuid(): void
    {
        $response = $this->app->handle($this->createRequest('GET', self::uri('42')));

        self::assertSame(404, $response->getStatusCode());
    }

    private static function uri(string $productId): string
    {
        return '/v1/products/' . $productId . '/stock';
    }
}
