<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use Makamay\StockFlow\Domain\Order\OrderId;
use PHPUnit\Framework\Attributes\Test;

/**
 * POST /v1/orders/{id}/place through the full app, against the test database.
 *
 * Two requests racing for the same stock can't be shown here: every test
 * runs on one connection, inside one transaction. The locking itself is
 * MySQL's SELECT ... FOR UPDATE (see PlaceOrder).
 */
final class PlaceOrderTest extends DatabaseHttpTestCase
{
    #[Test]
    public function it_places_the_order_and_reserves_its_stock(): void
    {
        [$tshirtId, $mugId] = $this->productsWithStock(['TSH-BLK-M' => 10, 'MUG-WHT' => 5]);
        $orderId = $this->createOrder([$tshirtId => 3, $mugId => 5]);

        $response = $this->app->handle($this->createRequest('POST', '/v1/orders/' . $orderId . '/place'));

        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $data = $this->decodeJsonResponse($response);
        self::assertSame($orderId, $data['id'] ?? null);
        self::assertSame('placed', $data['status'] ?? null);

        self::assertSame('placed', $this->connection->fetchOne('SELECT status FROM orders WHERE id = ?', [$orderId]));
        self::assertSame([10, 3], $this->stockOf($tshirtId));
        self::assertSame([5, 5], $this->stockOf($mugId));

        $stock = $this->decodeJsonResponse($this->app->handle($this->createRequest('GET', '/v1/products/' . $tshirtId . '/stock')));
        self::assertSame(7, $stock['available'] ?? null);
    }

    #[Test]
    public function it_refuses_short_lines_with_409_and_reserves_nothing(): void
    {
        [$tshirtId, $mugId, $capId] = $this->productsWithStock(['TSH-BLK-M' => 2, 'MUG-WHT' => 5, 'CAP-RED' => 0]);
        $orderId = $this->createOrder([$tshirtId => 5, $mugId => 1, $capId => 1]);

        // The failing request is the test's last (see DatabaseHttpTestCase).
        $response = $this->app->handle($this->createRequest('POST', '/v1/orders/' . $orderId . '/place'));

        self::assertSame(409, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame('Not enough stock to place the order.', $data['detail'] ?? null);
        self::assertSame([
            'lines.0.productId' => ['Requested 5, only 2 available.'],
            'lines.2.productId' => ['Requested 1, only 0 available.'],
        ], $data['errors'] ?? null);

        self::assertSame('draft', $this->connection->fetchOne('SELECT status FROM orders WHERE id = ?', [$orderId]));
        self::assertSame([2, 0], $this->stockOf($tshirtId));
        self::assertSame([5, 0], $this->stockOf($mugId));
    }

    #[Test]
    public function it_refuses_to_place_an_order_twice_with_409(): void
    {
        [$tshirtId] = $this->productsWithStock(['TSH-BLK-M' => 10]);
        $orderId = $this->createOrder([$tshirtId => 3]);
        $first = $this->app->handle($this->createRequest('POST', '/v1/orders/' . $orderId . '/place'));
        self::assertSame(200, $first->getStatusCode());

        // The failing request is the test's last (see DatabaseHttpTestCase).
        $response = $this->app->handle($this->createRequest('POST', '/v1/orders/' . $orderId . '/place'));

        self::assertSame(409, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame(
            sprintf('Order "%s" is placed; only a draft order can be placed.', $orderId),
            $data['detail'] ?? null,
        );
        self::assertSame([10, 3], $this->stockOf($tshirtId));
    }

    #[Test]
    public function reserved_stock_can_no_longer_be_removed(): void
    {
        [$tshirtId] = $this->productsWithStock(['TSH-BLK-M' => 10]);
        $orderId = $this->createOrder([$tshirtId => 3]);
        $this->app->handle($this->createRequest('POST', '/v1/orders/' . $orderId . '/place'));

        // The failing request is the test's last (see DatabaseHttpTestCase).
        $response = $this->app->handle($this->createRequest('POST', '/v1/products/' . $tshirtId . '/stock-movements', [
            'quantityChange' => -8,
            'reason' => 'damaged',
        ]));

        self::assertSame(409, $response->getStatusCode());
        self::assertSame([10, 3], $this->stockOf($tshirtId));
    }

    #[Test]
    public function an_unknown_order_is_404(): void
    {
        $id = OrderId::generate()->value;

        $response = $this->app->handle($this->createRequest('POST', '/v1/orders/' . $id . '/place'));

        self::assertSame(404, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame(sprintf('Order "%s" was not found.', $id), $data['detail'] ?? null);
    }

    #[Test]
    public function an_id_that_is_not_a_uuid_is_404(): void
    {
        $response = $this->app->handle($this->createRequest('POST', '/v1/orders/not-a-uuid/place'));

        self::assertSame(404, $response->getStatusCode());
    }

    /**
     * Creates one product per SKU in one category, each with that many units
     * on hand, and returns their IDs in the same order.
     *
     * @param array<string, int> $onHandBySku
     *
     * @return list<string>
     */
    private function productsWithStock(array $onHandBySku): array
    {
        $categoryId = $this->createCategory();
        $ids = [];

        foreach ($onHandBySku as $sku => $onHand) {
            $id = self::idOf($this->createProduct($sku, $categoryId));
            if ($onHand > 0) {
                $this->postCreated('/v1/products/' . $id . '/stock-movements', ['quantityChange' => $onHand, 'reason' => 'received']);
            }
            $ids[] = $id;
        }

        return $ids;
    }

    /**
     * Creates a draft order for a new customer and returns its ID.
     *
     * @param array<string, int> $quantityByProductId
     */
    private function createOrder(array $quantityByProductId): string
    {
        $lines = [];
        foreach ($quantityByProductId as $productId => $quantity) {
            $lines[] = ['productId' => $productId, 'quantity' => $quantity];
        }

        return self::idOf($this->postCreated('/v1/orders', ['customerId' => $this->createCustomer(), 'lines' => $lines]));
    }

    /**
     * @return array{int, int} on hand and reserved, read from the database
     */
    private function stockOf(string $productId): array
    {
        $row = $this->connection->fetchNumeric('SELECT on_hand, reserved FROM stock_items WHERE product_id = ?', [$productId]);
        self::assertIsArray($row);
        self::assertIsInt($row[0]);
        self::assertIsInt($row[1]);

        return [$row[0], $row[1]];
    }
}
