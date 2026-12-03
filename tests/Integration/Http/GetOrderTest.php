<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use Makamay\StockFlow\Domain\Order\OrderId;
use PHPUnit\Framework\Attributes\Test;

/**
 * Test GET /v1/orders/{id} using the full app and test database.
 */
final class GetOrderTest extends DatabaseHttpTestCase
{
    #[Test]
    public function it_returns_the_order_in_the_same_shape_as_when_it_was_created(): void
    {
        $created = $this->postCreated('/v1/orders', [
            'customerId' => $this->createCustomer(),
            'lines' => [['productId' => self::idOf($this->createProduct()), 'quantity' => 2]],
        ]);
        $this->entityManager->clear();

        $response = $this->app->handle($this->createRequest('GET', '/v1/orders/' . self::idOf($created)));

        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        self::assertSame($created, $this->decodeJsonResponse($response));
    }

    #[Test]
    public function an_unknown_order_is_404(): void
    {
        $id = OrderId::generate()->value;

        $response = $this->app->handle($this->createRequest('GET', '/v1/orders/' . $id));

        self::assertSame(404, $response->getStatusCode());
        self::assertSame(sprintf('Order "%s" was not found.', $id), $this->decodeJsonResponse($response)['detail'] ?? null);
    }

    #[Test]
    public function an_id_that_is_not_a_uuid_is_404(): void
    {
        self::assertSame(404, $this->app->handle($this->createRequest('GET', '/v1/orders/not-a-uuid'))->getStatusCode());
    }
}
