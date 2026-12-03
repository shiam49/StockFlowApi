<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use PHPUnit\Framework\Attributes\Test;

/**
 * Test GET /v1/orders using the full app and test database.
 */
final class ListOrdersTest extends DatabaseHttpTestCase
{
    #[Test]
    public function it_lists_orders_newest_first_and_filters_them(): void
    {
        $ada = $this->createCustomer('ada@example.com');
        $grace = $this->createCustomer('grace@example.com');
        $productId = self::idOf($this->createProduct());
        $this->postCreated('/v1/products/' . $productId . '/stock-movements', ['quantityChange' => 10, 'reason' => 'received']);

        $first = $this->createOrder($ada, $productId);
        $second = $this->createOrder($grace, $productId);
        $third = $this->createOrder($ada, $productId);
        $placed = $this->app->handle($this->createRequest('POST', '/v1/orders/' . $third . '/place'));
        self::assertSame(200, $placed->getStatusCode(), (string) $placed->getBody());
        $this->entityManager->clear();

        self::assertSame([$third, $second, $first], $this->idsOf($this->list('')));
        self::assertSame([$third, $first], $this->idsOf($this->list('?customerId=' . $ada)));
        self::assertSame([$third], $this->idsOf($this->list('?status=placed')));
        self::assertSame([$second], $this->idsOf($this->list('?customerId=' . $grace . '&status=draft')));

        // Each item has the same shape as GET /v1/orders/{id}, lines included.
        $data = $this->list('?status=placed')['data'] ?? null;
        self::assertIsArray($data);
        $one = $this->app->handle($this->createRequest('GET', '/v1/orders/' . $third));
        self::assertSame([$this->decodeJsonResponse($one)], $data);
    }

    #[Test]
    public function it_returns_pages_with_a_cursor_for_the_next(): void
    {
        $customer = $this->createCustomer();
        $productId = self::idOf($this->createProduct());
        $first = $this->createOrder($customer, $productId);
        $second = $this->createOrder($customer, $productId);
        $third = $this->createOrder($customer, $productId);

        $page = $this->list('?limit=2');
        self::assertSame([$third, $second], $this->idsOf($page));
        $cursor = $page['nextCursor'] ?? null;
        self::assertIsString($cursor);

        $next = $this->list('?limit=2&cursor=' . $cursor);
        self::assertSame([$first], $this->idsOf($next));
        self::assertNull($next['nextCursor']);
    }

    #[Test]
    public function invalid_parameters_are_422(): void
    {
        $response = $this->app->handle($this->createRequest('GET', '/v1/orders?status=lost'));

        self::assertSame(422, $response->getStatusCode());
        self::assertSame(
            ['status' => ['"lost" is not a valid status. Use one of: draft, placed, paid, shipped, cancelled.']],
            $this->decodeJsonResponse($response)['errors'] ?? null,
        );
    }

    private function createOrder(string $customerId, string $productId): string
    {
        return self::idOf($this->postCreated('/v1/orders', [
            'customerId' => $customerId,
            'lines' => [['productId' => $productId, 'quantity' => 1]],
        ]));
    }

    /**
     * @return array<mixed> the decoded response body
     */
    private function list(string $query): array
    {
        $response = $this->app->handle($this->createRequest('GET', '/v1/orders' . $query));
        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        return $this->decodeJsonResponse($response);
    }

    /**
     * @param array<mixed> $page
     *
     * @return list<string>
     */
    private function idsOf(array $page): array
    {
        $data = $page['data'] ?? null;
        self::assertIsArray($data);

        $ids = [];
        foreach ($data as $order) {
            self::assertIsArray($order);
            $ids[] = self::idOf($order);
        }

        return $ids;
    }
}
