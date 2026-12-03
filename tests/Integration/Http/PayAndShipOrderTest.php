<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use Makamay\StockFlow\Domain\Order\OrderId;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;

/**
 * POST /v1/orders/{id}/pay and /ship through the full app, against the test
 * database.
 */
final class PayAndShipOrderTest extends DatabaseHttpTestCase
{
    #[Test]
    public function an_order_is_placed_paid_and_shipped_and_its_units_leave_the_stock(): void
    {
        [$orderId, $productId] = $this->placedOrder(onHand: 10, quantity: 3);

        $paid = $this->post('/v1/orders/' . $orderId . '/pay');
        self::assertSame(200, $paid->getStatusCode(), (string) $paid->getBody());
        self::assertSame('paid', $this->decodeJsonResponse($paid)['status'] ?? null);

        $shipped = $this->post('/v1/orders/' . $orderId . '/ship');
        self::assertSame(200, $shipped->getStatusCode(), (string) $shipped->getBody());
        self::assertSame('shipped', $this->decodeJsonResponse($shipped)['status'] ?? null);

        self::assertSame('shipped', $this->connection->fetchOne('SELECT status FROM orders WHERE id = ?', [$orderId]));
        self::assertSame(
            ['on_hand' => 7, 'reserved' => 0],
            $this->connection->fetchAssociative('SELECT on_hand, reserved FROM stock_items WHERE product_id = ?', [$productId]),
        );
        self::assertSame(
            [['received', 10, 10], ['shipped', -3, 7]],
            $this->connection->fetchAllNumeric(
                'SELECT reason, quantity_change, on_hand_after FROM stock_movements WHERE product_id = ? ORDER BY id',
                [$productId],
            ),
        );
    }

    #[Test]
    public function a_draft_cannot_be_paid(): void
    {
        $orderId = $this->draftOrder();

        // The failing request is the test's last (see DatabaseHttpTestCase).
        $response = $this->post('/v1/orders/' . $orderId . '/pay');

        self::assertSame(409, $response->getStatusCode());
        self::assertSame(
            sprintf('Order "%s" can\'t be paid: it is draft.', $orderId),
            $this->decodeJsonResponse($response)['detail'] ?? null,
        );
    }

    #[Test]
    public function an_unpaid_order_cannot_be_shipped_and_keeps_its_stock(): void
    {
        [$orderId, $productId] = $this->placedOrder(onHand: 10, quantity: 3);

        // The failing request is the test's last (see DatabaseHttpTestCase).
        $response = $this->post('/v1/orders/' . $orderId . '/ship');

        self::assertSame(409, $response->getStatusCode());
        self::assertSame(
            sprintf('Order "%s" can\'t be shipped: it is placed.', $orderId),
            $this->decodeJsonResponse($response)['detail'] ?? null,
        );
        self::assertSame(
            ['on_hand' => 10, 'reserved' => 3],
            $this->connection->fetchAssociative('SELECT on_hand, reserved FROM stock_items WHERE product_id = ?', [$productId]),
        );
    }

    #[Test]
    public function paying_or_shipping_an_unknown_order_is_404(): void
    {
        $id = OrderId::generate()->value;

        self::assertSame(404, $this->post('/v1/orders/' . $id . '/pay')->getStatusCode());
        self::assertSame(404, $this->post('/v1/orders/not-a-uuid/ship')->getStatusCode());
    }

    private function post(string $uri): ResponseInterface
    {
        return $this->app->handle($this->createRequest('POST', $uri));
    }

    private function draftOrder(): string
    {
        $productId = self::idOf($this->createProduct());

        return self::idOf($this->postCreated('/v1/orders', [
            'customerId' => $this->createCustomer(),
            'lines' => [['productId' => $productId, 'quantity' => 1]],
        ]));
    }

    /**
     * A placed order for one new product with this much stock.
     *
     * @return array{string, string} order ID and product ID
     */
    private function placedOrder(int $onHand, int $quantity): array
    {
        $productId = self::idOf($this->createProduct());
        $this->postCreated('/v1/products/' . $productId . '/stock-movements', ['quantityChange' => $onHand, 'reason' => 'received']);
        $orderId = self::idOf($this->postCreated('/v1/orders', [
            'customerId' => $this->createCustomer(),
            'lines' => [['productId' => $productId, 'quantity' => $quantity]],
        ]));

        $placed = $this->post('/v1/orders/' . $orderId . '/place');
        self::assertSame(200, $placed->getStatusCode(), (string) $placed->getBody());

        return [$orderId, $productId];
    }
}
