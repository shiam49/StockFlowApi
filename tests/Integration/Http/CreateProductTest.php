<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use Faker\Factory;
use Makamay\StockFlow\Domain\Category\CategoryId;
use PHPUnit\Framework\Attributes\Test;

/**
 * POST /v1/products through the full app, against the test database.
 */
final class CreateProductTest extends DatabaseHttpTestCase
{
    #[Test]
    public function it_creates_an_active_product(): void
    {
        $categoryId = $this->createCategory();

        $response = $this->app->handle($this->createRequest('POST', '/v1/products', [
            'sku' => 'tsh-blk-m',
            'name' => 'Black T-shirt, size M',
            'price' => ['amount' => 1999, 'currency' => 'EUR'],
            'categoryId' => $categoryId,
        ]));

        self::assertSame(201, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);

        $id = $data['id'] ?? null;
        self::assertIsString($id);
        self::assertSame('/v1/products/' . $id, $response->getHeaderLine('Location'));
        unset($data['id']);
        self::assertSame([
            'sku' => 'TSH-BLK-M',
            'name' => 'Black T-shirt, size M',
            'price' => ['amount' => 1999, 'currency' => 'EUR'],
            'categoryId' => $categoryId,
            'active' => true,
        ], $data);

        self::assertSame(
            ['sku' => 'TSH-BLK-M', 'price_amount' => 1999, 'price_currency' => 'EUR', 'category_id' => $categoryId, 'active' => 1],
            $this->connection->fetchAssociative(
                'SELECT sku, price_amount, price_currency, category_id, active FROM products WHERE id = ?',
                [$id],
            ),
        );
    }

    #[Test]
    public function it_rejects_an_invalid_body_with_422_and_saves_nothing(): void
    {
        $response = $this->app->handle($this->createRequest('POST', '/v1/products', [
            'sku' => 'TSH_BLK',
            'name' => 'Black T-shirt',
            'price' => ['amount' => 19.99, 'currency' => 'EUR'],
        ]));

        self::assertSame(422, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame([
            'sku' => ['"TSH_BLK" is not a valid SKU: use 3 to 32 letters, digits and hyphens, starting with a letter or digit.'],
            'price.amount' => ['This field must be a whole number.'],
            'categoryId' => ['This field is required.'],
        ], $data['errors'] ?? null);

        self::assertSame(0, $this->connection->fetchOne('SELECT COUNT(*) FROM products'));
    }

    #[Test]
    public function it_rejects_an_unknown_category_with_422(): void
    {
        $response = $this->app->handle($this->createRequest('POST', '/v1/products', [
            'sku' => 'TSH-BLK-M',
            'name' => 'Black T-shirt',
            'price' => ['amount' => 1999, 'currency' => 'EUR'],
            'categoryId' => CategoryId::generate()->value,
        ]));

        self::assertSame(422, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame(['categoryId' => ['This category does not exist.']], $data['errors'] ?? null);
    }

    #[Test]
    public function it_rejects_a_sku_that_is_already_taken_with_409(): void
    {
        $body = [
            'sku' => 'TSH-BLK-M',
            'name' => 'Black T-shirt',
            'price' => ['amount' => 1999, 'currency' => 'EUR'],
            'categoryId' => $this->createCategory(),
        ];
        $this->app->handle($this->createRequest('POST', '/v1/products', $body));

        // The failing request is the test's last (see DatabaseHttpTestCase).
        $response = $this->app->handle($this->createRequest('POST', '/v1/products', ['sku' => 'tsh-blk-m'] + $body));

        self::assertSame(409, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame('A product with SKU "TSH-BLK-M" already exists.', $data['detail'] ?? null);
    }

    /**
     * Creates a category through the API and returns its ID.
     */
    private function createCategory(): string
    {
        $response = $this->app->handle($this->createRequest('POST', '/v1/categories', ['name' => Factory::create()->company()]));
        self::assertSame(201, $response->getStatusCode());

        $id = $this->decodeJsonResponse($response)['id'] ?? null;
        self::assertIsString($id);

        return $id;
    }
}
