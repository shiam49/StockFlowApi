<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Product\ProductId;
use PHPUnit\Framework\Attributes\Test;

/**
 * POST /v1/orders through the full app, against the test database.
 */
final class CreateOrderTest extends DatabaseHttpTestCase
{
    #[Test]
    public function it_creates_a_draft_order_with_its_lines(): void
    {
        $customerId = $this->createCustomer();
        $categoryId = $this->createCategory();
        $tshirtId = self::idOf($this->createProduct('TSH-BLK-M', $categoryId));
        $mugId = self::idOf($this->createProduct('MUG-WHT', $categoryId));

        $response = $this->app->handle($this->createRequest('POST', '/v1/orders', [
            'customerId' => $customerId,
            'lines' => [
                ['productId' => $tshirtId, 'quantity' => 2],
                ['productId' => $mugId, 'quantity' => 1],
            ],
        ]));

        self::assertSame(201, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);

        $id = self::idOf($data);
        self::assertSame('/v1/orders/' . $id, $response->getHeaderLine('Location'));
        $createdAt = $data['createdAt'] ?? null;
        self::assertIsString($createdAt);
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\+00:00$/', $createdAt);
        unset($data['id'], $data['createdAt']);

        // Both test products cost 19.99 EUR (see DatabaseHttpTestCase::productBody()).
        self::assertSame([
            'customerId' => $customerId,
            'status' => 'draft',
            'currency' => 'EUR',
            'cancelReason' => null,
            'lines' => [
                [
                    'productId' => $tshirtId,
                    'quantity' => 2,
                    'unitPrice' => ['amount' => 1999, 'currency' => 'EUR'],
                    'total' => ['amount' => 3998, 'currency' => 'EUR'],
                ],
                [
                    'productId' => $mugId,
                    'quantity' => 1,
                    'unitPrice' => ['amount' => 1999, 'currency' => 'EUR'],
                    'total' => ['amount' => 1999, 'currency' => 'EUR'],
                ],
            ],
            'total' => ['amount' => 5997, 'currency' => 'EUR'],
        ], $data);

        self::assertSame(
            ['customer_id' => $customerId, 'currency' => 'EUR', 'status' => 'draft'],
            $this->connection->fetchAssociative('SELECT customer_id, currency, status FROM orders WHERE id = ?', [$id]),
        );
        self::assertSame(
            [[$tshirtId, 2, 1999], [$mugId, 1, 1999]],
            $this->connection->fetchAllNumeric(
                'SELECT product_id, quantity, unit_price_amount FROM order_lines WHERE order_id = ? ORDER BY id',
                [$id],
            ),
        );
    }

    #[Test]
    public function it_rejects_an_invalid_body_with_422_and_saves_nothing(): void
    {
        $response = $this->app->handle($this->createRequest('POST', '/v1/orders', [
            'customerId' => 'ada',
            'lines' => [['productId' => ProductId::generate()->value, 'quantity' => 0]],
        ]));

        self::assertSame(422, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame([
            'customerId' => ['"ada" is not a valid customer ID.'],
            'lines.0.quantity' => ['This field must be between 1 and 1000.'],
        ], $data['errors'] ?? null);
        self::assertSame(0, $this->connection->fetchOne('SELECT COUNT(*) FROM orders'));
    }

    #[Test]
    public function it_rejects_an_unknown_customer_with_422(): void
    {
        $productId = self::idOf($this->createProduct());

        // The failing request is the test's last (see DatabaseHttpTestCase).
        $response = $this->app->handle($this->createRequest('POST', '/v1/orders', [
            'customerId' => CustomerId::generate()->value,
            'lines' => [['productId' => $productId, 'quantity' => 1]],
        ]));

        self::assertSame(422, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame(['customerId' => ['This customer does not exist.']], $data['errors'] ?? null);
        self::assertSame(0, $this->connection->fetchOne('SELECT COUNT(*) FROM orders'));
    }

    #[Test]
    public function it_rejects_unknown_and_inactive_products_with_422_per_line(): void
    {
        $customerId = $this->createCustomer();
        $categoryId = $this->createCategory();
        $tshirtId = self::idOf($this->createProduct('TSH-BLK-M', $categoryId));
        $capId = self::idOf($this->createProduct('CAP-RED', $categoryId));
        $this->app->handle($this->createRequest('DELETE', '/v1/products/' . $capId));

        // The failing request is the test's last (see DatabaseHttpTestCase).
        $response = $this->app->handle($this->createRequest('POST', '/v1/orders', [
            'customerId' => $customerId,
            'lines' => [
                ['productId' => $tshirtId, 'quantity' => 1],
                ['productId' => ProductId::generate()->value, 'quantity' => 1],
                ['productId' => $capId, 'quantity' => 1],
            ],
        ]));

        self::assertSame(422, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame([
            'lines.1.productId' => ['This product does not exist.'],
            'lines.2.productId' => ['Product "CAP-RED" is not available.'],
        ], $data['errors'] ?? null);
        self::assertSame(0, $this->connection->fetchOne('SELECT COUNT(*) FROM orders'));
        self::assertSame(0, $this->connection->fetchOne('SELECT COUNT(*) FROM order_lines'));
    }

    #[Test]
    public function a_retry_with_the_same_idempotency_key_returns_the_first_order(): void
    {
        $customerId = $this->createCustomer();
        $productId = self::idOf($this->createProduct());
        $body = ['customerId' => $customerId, 'lines' => [['productId' => $productId, 'quantity' => 2]]];

        $first = $this->app->handle($this->createRequest('POST', '/v1/orders', $body)->withHeader('Idempotency-Key', 'order-key-1'));
        $retry = $this->app->handle($this->createRequest('POST', '/v1/orders', $body)->withHeader('Idempotency-Key', 'order-key-1'));

        self::assertSame(201, $first->getStatusCode());
        self::assertFalse($first->hasHeader('Idempotent-Replayed'));
        self::assertSame(201, $retry->getStatusCode());
        self::assertSame('true', $retry->getHeaderLine('Idempotent-Replayed'));
        $id = self::idOf($this->decodeJsonResponse($first));
        self::assertSame($id, self::idOf($this->decodeJsonResponse($retry)));
        self::assertSame('/v1/orders/' . $id, $retry->getHeaderLine('Location'));
        self::assertSame(1, $this->connection->fetchOne('SELECT COUNT(*) FROM orders'));
        self::assertSame($id, $this->connection->fetchOne('SELECT order_id FROM idempotency_keys WHERE idempotency_key = ?', ['order-key-1']));
    }

    #[Test]
    public function the_same_idempotency_key_with_a_different_body_is_422(): void
    {
        $customerId = $this->createCustomer();
        $productId = self::idOf($this->createProduct());
        $this->app->handle($this->createRequest('POST', '/v1/orders', [
            'customerId' => $customerId,
            'lines' => [['productId' => $productId, 'quantity' => 2]],
        ])->withHeader('Idempotency-Key', 'order-key-1'));

        // The failing request is the test's last (see DatabaseHttpTestCase).
        $response = $this->app->handle($this->createRequest('POST', '/v1/orders', [
            'customerId' => $customerId,
            'lines' => [['productId' => $productId, 'quantity' => 3]],
        ])->withHeader('Idempotency-Key', 'order-key-1'));

        self::assertSame(422, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame('The request headers are invalid.', $data['detail'] ?? null);
        self::assertSame(['Idempotency-Key' => ['This key was already used for a different order.']], $data['errors'] ?? null);
        self::assertSame(1, $this->connection->fetchOne('SELECT COUNT(*) FROM orders'));
    }

    #[Test]
    public function an_invalid_idempotency_key_is_422(): void
    {
        $response = $this->app->handle($this->createRequest('POST', '/v1/orders', [
            'customerId' => CustomerId::generate()->value,
            'lines' => [['productId' => ProductId::generate()->value, 'quantity' => 1]],
        ])->withHeader('Idempotency-Key', 'not valid'));

        self::assertSame(422, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame(
            ['Idempotency-Key' => ['The key must be 1 to 255 visible ASCII characters without spaces.']],
            $data['errors'] ?? null,
        );
    }
}
