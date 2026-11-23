<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use PHPUnit\Framework\Attributes\Test;

/**
 * GET /v1/products through the full app, against the test database.
 */
final class ListProductsTest extends DatabaseHttpTestCase
{
    #[Test]
    public function it_lists_all_products_oldest_first_inside_data(): void
    {
        $clothing = $this->createCategory('Clothing');
        $shirt = $this->createProduct('TSH-BLK-M', $clothing);
        $socks = $this->createProduct('SCK-WHT-L', $clothing);

        self::assertSame(['data' => [$shirt, $socks], 'nextCursor' => null], $this->list(''));
    }

    #[Test]
    public function it_filters_by_category_and_active(): void
    {
        $clothing = $this->createCategory('Clothing');
        $office = $this->createCategory('Office supplies');
        $shirt = $this->createProduct('TSH-BLK-M', $clothing);
        $pen = $this->createProduct('PEN-BLU', $office);
        $socks = $this->createProduct('SCK-WHT-L', $clothing);

        // Products can't be deactivated yet (step 30), so set the column directly.
        $this->connection->executeStatement('UPDATE products SET active = 0 WHERE sku = ?', ['SCK-WHT-L']);
        $this->entityManager->clear();
        $socks['active'] = false;

        self::assertSame(['data' => [$shirt, $socks], 'nextCursor' => null], $this->list('?categoryId=' . $clothing));
        self::assertSame(['data' => [$shirt, $pen], 'nextCursor' => null], $this->list('?active=true'));
        self::assertSame(['data' => [$socks], 'nextCursor' => null], $this->list('?active=false'));
        self::assertSame(['data' => [$shirt], 'nextCursor' => null], $this->list('?categoryId=' . $clothing . '&active=true'));
    }

    #[Test]
    public function an_empty_result_is_an_empty_data_array(): void
    {
        self::assertSame(['data' => [], 'nextCursor' => null], $this->list('?active=false'));
    }

    #[Test]
    public function it_pages_through_the_products_with_the_cursor(): void
    {
        $category = $this->createCategory('Clothing');
        $products = [];
        foreach (['AAA-1', 'BBB-2', 'CCC-3', 'DDD-4', 'EEE-5'] as $sku) {
            $products[] = $this->createProduct($sku, $category);
        }

        $pages = [];
        $query = '?limit=2';
        do {
            $page = $this->list($query);
            $pages[] = $page['data'] ?? null;
            $nextCursor = $page['nextCursor'] ?? null;
            $query = '?limit=2&cursor=' . (is_string($nextCursor) ? $nextCursor : '');
        } while ($nextCursor !== null && count($pages) < 10);

        self::assertSame([[$products[0], $products[1]], [$products[2], $products[3]], [$products[4]]], $pages);
    }

    #[Test]
    public function a_full_last_page_has_no_next_cursor(): void
    {
        $category = $this->createCategory('Clothing');
        $shirt = $this->createProduct('TSH-BLK-M', $category);
        $socks = $this->createProduct('SCK-WHT-L', $category);

        self::assertSame(['data' => [$shirt, $socks], 'nextCursor' => null], $this->list('?limit=2'));
    }

    #[Test]
    public function invalid_limit_and_cursor_return_422(): void
    {
        $response = $this->app->handle($this->createRequest('GET', '/v1/products?limit=500&cursor=abc'));

        self::assertSame(422, $response->getStatusCode());
        self::assertSame([
            'limit' => ['This field must be between 1 and 100.'],
            'cursor' => ['This cursor is invalid.'],
        ], $this->decodeJsonResponse($response)['errors'] ?? null);
    }

    #[Test]
    public function invalid_filter_values_return_422_with_field_errors(): void
    {
        $response = $this->app->handle($this->createRequest('GET', '/v1/products?categoryId=abc&active=maybe'));

        self::assertSame(422, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame('The query parameters are invalid.', $data['detail'] ?? null);
        self::assertSame([
            'categoryId' => ['"abc" is not a valid category ID.'],
            'active' => ['This field must be "true" or "false".'],
        ], $data['errors'] ?? null);
    }

    /**
     * @return array<mixed> the decoded response body
     */
    private function list(string $query): array
    {
        $response = $this->app->handle($this->createRequest('GET', '/v1/products' . $query));
        self::assertSame(200, $response->getStatusCode());

        return $this->decodeJsonResponse($response);
    }

    /**
     * Creates a category through the API and returns its ID.
     */
    private function createCategory(string $name): string
    {
        $id = $this->post('/v1/categories', ['name' => $name])['id'] ?? null;
        self::assertIsString($id);

        return $id;
    }

    /**
     * Creates a product through the API and returns the response body.
     *
     * @return array<mixed>
     */
    private function createProduct(string $sku, string $categoryId): array
    {
        return $this->post('/v1/products', [
            'sku' => $sku,
            'name' => $sku,
            'price' => ['amount' => 1000, 'currency' => 'EUR'],
            'categoryId' => $categoryId,
        ]);
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<mixed>
     */
    private function post(string $uri, array $body): array
    {
        $response = $this->app->handle($this->createRequest('POST', $uri, $body));
        self::assertSame(201, $response->getStatusCode());

        return $this->decodeJsonResponse($response);
    }
}
