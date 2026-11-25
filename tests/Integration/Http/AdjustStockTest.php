<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use Makamay\StockFlow\Domain\Product\ProductId;
use PHPUnit\Framework\Attributes\Test;

/**
 * POST /v1/products/{id}/stock-movements through the full app, against the
 * test database.
 */
final class AdjustStockTest extends DatabaseHttpTestCase
{
    #[Test]
    public function it_adds_stock_and_returns_the_movement_with_201(): void
    {
        $productId = self::idOf($this->createProduct());

        $response = $this->app->handle($this->createRequest('POST', self::uri($productId), [
            'quantityChange' => 10,
            'reason' => 'received',
        ]));

        self::assertSame(201, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);

        $movementId = self::idOf($data);
        $occurredAt = $data['occurredAt'] ?? null;
        self::assertIsString($occurredAt);
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\+00:00$/', $occurredAt);
        unset($data['id'], $data['occurredAt']);
        self::assertSame([
            'productId' => $productId,
            'quantityChange' => 10,
            'reason' => 'received',
            'onHandAfter' => 10,
        ], $data);

        self::assertSame(10, $this->connection->fetchOne('SELECT on_hand FROM stock_items WHERE product_id = ?', [$productId]));
        self::assertSame(
            ['product_id' => $productId, 'quantity_change' => 10, 'reason' => 'received', 'on_hand_after' => 10],
            $this->connection->fetchAssociative(
                'SELECT product_id, quantity_change, reason, on_hand_after FROM stock_movements WHERE id = ?',
                [$movementId],
            ),
        );
    }

    #[Test]
    public function it_removes_stock_and_keeps_every_movement(): void
    {
        $productId = self::idOf($this->createProduct());
        $this->postCreated(self::uri($productId), ['quantityChange' => 10, 'reason' => 'received']);

        $data = $this->postCreated(self::uri($productId), ['quantityChange' => -3, 'reason' => 'damaged']);

        self::assertSame(-3, $data['quantityChange'] ?? null);
        self::assertSame(7, $data['onHandAfter'] ?? null);
        self::assertSame(7, $this->connection->fetchOne('SELECT on_hand FROM stock_items WHERE product_id = ?', [$productId]));
        self::assertSame(
            [[10, 'received', 10], [-3, 'damaged', 7]],
            $this->connection->fetchAllNumeric(
                'SELECT quantity_change, reason, on_hand_after FROM stock_movements WHERE product_id = ? ORDER BY id',
                [$productId],
            ),
        );
    }

    #[Test]
    public function it_rejects_an_invalid_body_with_422_and_changes_nothing(): void
    {
        $productId = self::idOf($this->createProduct());

        $response = $this->app->handle($this->createRequest('POST', self::uri($productId), [
            'quantityChange' => 0,
            'reason' => 'lost',
        ]));

        self::assertSame(422, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame([
            'quantityChange' => ['This field must not be 0.'],
            'reason' => ['"lost" is not a valid reason. Use one of: received, correction, damaged.'],
        ], $data['errors'] ?? null);
        self::assertSame(0, $this->connection->fetchOne('SELECT COUNT(*) FROM stock_movements'));
    }

    #[Test]
    public function it_refuses_to_remove_more_than_is_available_with_409(): void
    {
        $productId = self::idOf($this->createProduct());
        $this->postCreated(self::uri($productId), ['quantityChange' => 2, 'reason' => 'received']);

        // The failing request is the test's last (see DatabaseHttpTestCase).
        $response = $this->app->handle($this->createRequest('POST', self::uri($productId), [
            'quantityChange' => -5,
            'reason' => 'damaged',
        ]));

        self::assertSame(409, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame(
            sprintf('Cannot remove 5 units of product "%s": only 2 are available.', $productId),
            $data['detail'] ?? null,
        );
        self::assertSame(2, $this->connection->fetchOne('SELECT on_hand FROM stock_items WHERE product_id = ?', [$productId]));
        self::assertSame(1, $this->connection->fetchOne('SELECT COUNT(*) FROM stock_movements'));
    }

    #[Test]
    public function it_returns_404_for_an_unknown_product(): void
    {
        $productId = ProductId::generate()->value;

        $response = $this->app->handle($this->createRequest('POST', self::uri($productId), [
            'quantityChange' => 1,
            'reason' => 'received',
        ]));

        self::assertSame(404, $response->getStatusCode());
        $data = $this->decodeJsonResponse($response);
        self::assertSame(sprintf('No stock was found for product "%s".', $productId), $data['detail'] ?? null);
    }

    #[Test]
    public function it_returns_404_for_an_id_that_is_not_a_uuid(): void
    {
        $response = $this->app->handle($this->createRequest('POST', self::uri('42'), [
            'quantityChange' => 1,
            'reason' => 'received',
        ]));

        self::assertSame(404, $response->getStatusCode());
    }

    private static function uri(string $productId): string
    {
        return '/v1/products/' . $productId . '/stock-movements';
    }
}
