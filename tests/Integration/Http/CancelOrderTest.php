<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;

/**
 * POST /v1/orders/{id}/cancel through the full app, against the test database.
 */
final class CancelOrderTest extends DatabaseHttpTestCase
{
    #[Test]
    public function cancelling_a_placed_order_releases_its_stock_and_keeps_the_reason(): void
    {
        [$orderId, $productId] = $this->placedOrder(onHand: 10, quantity: 3);

        $response = $this->post('/v1/orders/' . $orderId . '/cancel', ['reason' => 'The customer changed their mind.']);

        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $data = $this->decodeJsonResponse($response);
        self::assertSame('cancelled', $data['status'] ?? null);
        self::assertSame('The customer changed their mind.', $data['cancelReason'] ?? null);
        self::assertSame(
            ['status' => 'cancelled', 'cancel_reason' => 'The customer changed their mind.'],
            $this->connection->fetchAssociative('SELECT status, cancel_reason FROM orders WHERE id = ?', [$orderId]),
        );
        self::assertSame(
            ['on_hand' => 10, 'reserved' => 0],
            $this->connection->fetchAssociative('SELECT on_hand, reserved FROM stock_items WHERE product_id = ?', [$productId]),
        );
        // Releasing doesn't change on hand, so only the "received" movement exists.
        self::assertSame(1, $this->connection->fetchOne('SELECT COUNT(*) FROM stock_movements WHERE product_id = ?', [$productId]));
    }

    #[Test]
    public function cancelling_without_a_body_works(): void
    {
        [$orderId] = $this->placedOrder(onHand: 10, quantity: 3);

        $response = $this->post('/v1/orders/' . $orderId . '/cancel');

        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $data = $this->decodeJsonResponse($response);
        self::assertSame('cancelled', $data['status'] ?? null);
        self::assertArrayHasKey('cancelReason', $data);
        self::assertNull($data['cancelReason']);
    }

    #[Test]
    public function a_shipped_order_cannot_be_cancelled_and_keeps_its_stock(): void
    {
        [$orderId, $productId] = $this->placedOrder(onHand: 10, quantity: 3);
        $this->post('/v1/orders/' . $orderId . '/pay');
        $this->post('/v1/orders/' . $orderId . '/ship');

        // The failing request is the test's last (see DatabaseHttpTestCase).
        $response = $this->post('/v1/orders/' . $orderId . '/cancel');

        self::assertSame(409, $response->getStatusCode());
        self::assertSame(
            sprintf('Order "%s" can\'t be cancelled: it is shipped.', $orderId),
            $this->decodeJsonResponse($response)['detail'] ?? null,
        );
        self::assertSame(
            ['on_hand' => 7, 'reserved' => 0],
            $this->connection->fetchAssociative('SELECT on_hand, reserved FROM stock_items WHERE product_id = ?', [$productId]),
        );
    }

    #[Test]
    public function an_invalid_reason_is_422_and_the_order_stays_placed(): void
    {
        [$orderId] = $this->placedOrder(onHand: 10, quantity: 3);

        $response = $this->post('/v1/orders/' . $orderId . '/cancel', ['reason' => '   ']);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame(['reason' => ['This field must not be empty.']], $this->decodeJsonResponse($response)['errors'] ?? null);
        self::assertSame('placed', $this->connection->fetchOne('SELECT status FROM orders WHERE id = ?', [$orderId]));
    }

    /**
     * @param array<string, mixed>|null $body
     */
    private function post(string $uri, ?array $body = null): ResponseInterface
    {
        return $this->app->handle($this->createRequest('POST', $uri, $body));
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
