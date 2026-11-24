<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use Makamay\StockFlow\Domain\Product\ProductId;
use PHPUnit\Framework\Attributes\Test;

/**
 * GET /v1/products/{id} through the full app, against the test database.
 */
final class GetProductTest extends DatabaseHttpTestCase
{
    #[Test]
    public function it_returns_a_product_as_created(): void
    {
        $created = $this->createProduct();

        $response = $this->app->handle($this->createRequest('GET', '/v1/products/' . self::idOf($created)));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame($created, $this->decodeJsonResponse($response));
    }

    #[Test]
    public function a_second_read_is_served_from_the_cache(): void
    {
        $created = $this->createProduct();
        $id = self::idOf($created);
        $this->app->handle($this->createRequest('GET', '/v1/products/' . $id));

        $this->connection->executeStatement('UPDATE products SET name = ? WHERE id = ?', ['Changed in MySQL', $id]);
        $this->entityManager->clear();

        $response = $this->app->handle($this->createRequest('GET', '/v1/products/' . $id));

        self::assertSame($created, $this->decodeJsonResponse($response));
    }

    #[Test]
    public function the_location_header_of_post_leads_to_the_product(): void
    {
        $location = $this->app
            ->handle($this->createRequest('POST', '/v1/products', $this->productBody()))
            ->getHeaderLine('Location');

        $response = $this->app->handle($this->createRequest('GET', $location));

        self::assertSame(200, $response->getStatusCode());
    }

    #[Test]
    public function an_unknown_id_returns_404(): void
    {
        $id = ProductId::generate()->value;

        $response = $this->app->handle($this->createRequest('GET', '/v1/products/' . $id));

        self::assertSame(404, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame(sprintf('Product "%s" was not found.', $id), $data['detail'] ?? null);
    }

    #[Test]
    public function an_id_that_is_not_a_uuid_returns_404(): void
    {
        $response = $this->app->handle($this->createRequest('GET', '/v1/products/abc'));

        self::assertSame(404, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame('Product "abc" was not found.', $data['detail'] ?? null);
    }
}
