<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use Makamay\StockFlow\Domain\Product\ProductId;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ServerRequestInterface;

/**
 * GET /v1/products/{id} through the full app, against the test database.
 */
final class GetProductTest extends DatabaseHttpTestCase
{
    #[Test]
    public function it_returns_a_product_as_created(): void
    {
        $created = $this->createProduct();
        $id = $created['id'] ?? null;
        self::assertIsString($id);

        $response = $this->app->handle($this->createRequest('GET', '/v1/products/' . $id));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame($created, $this->decodeJsonResponse($response));
    }

    #[Test]
    public function the_location_header_of_post_leads_to_the_product(): void
    {
        $location = $this->app
            ->handle($this->productRequest())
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

    /**
     * Creates a product (and its category) through the API and returns the response body.
     *
     * @return array<mixed>
     */
    private function createProduct(): array
    {
        $response = $this->app->handle($this->productRequest());
        self::assertSame(201, $response->getStatusCode());

        return $this->decodeJsonResponse($response);
    }

    /**
     * A POST /v1/products request for a new product in a new category.
     */
    private function productRequest(): ServerRequestInterface
    {
        $category = $this->decodeJsonResponse(
            $this->app->handle($this->createRequest('POST', '/v1/categories', ['name' => 'Clothing'])),
        );

        return $this->createRequest('POST', '/v1/products', [
            'sku' => 'TSH-BLK-M',
            'name' => 'Black T-shirt, size M',
            'price' => ['amount' => 1999, 'currency' => 'EUR'],
            'categoryId' => $category['id'] ?? null,
        ]);
    }
}
