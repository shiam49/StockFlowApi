<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;

/**
 * Customers only see and change their own orders; admins see all.
 * Another customer's order answers 404, so its ID reveals nothing.
 */
final class OrderOwnershipTest extends DatabaseHttpTestCase
{
    /** @var array{accessToken: string, customerId: string} */
    private array $ada;

    /** @var array{accessToken: string, customerId: string} */
    private array $grace;

    private string $productId;

    private string $adminAccessToken;

    protected function setUp(): void
    {
        parent::setUp();

        // Set up as admin: a product with stock and two customers.
        $this->adminAccessToken = $this->adminAccessToken();
        $this->productId = self::idOf($this->createProduct());
        $this->postCreated('/v1/products/' . $this->productId . '/stock-movements', ['quantityChange' => 10, 'reason' => 'received']);
        $this->ada = $this->logInNewCustomer();
        $this->grace = $this->logInNewCustomer();
    }

    #[Test]
    public function a_customer_orders_for_themselves_without_sending_a_customer_id(): void
    {
        $this->accessToken = $this->ada['accessToken'];

        $response = $this->send('POST', '/v1/orders', ['lines' => [['productId' => $this->productId, 'quantity' => 1]]]);

        self::assertSame(201, $response->getStatusCode(), (string) $response->getBody());
        self::assertSame($this->ada['customerId'], $this->decodeJsonResponse($response)['customerId'] ?? null);
    }

    #[Test]
    public function a_customer_cannot_order_for_another_customer(): void
    {
        $this->accessToken = $this->ada['accessToken'];

        $response = $this->send('POST', '/v1/orders', [
            'customerId' => $this->grace['customerId'],
            'lines' => [['productId' => $this->productId, 'quantity' => 1]],
        ]);

        self::assertSame(403, $response->getStatusCode());
        self::assertSame('Customers may only use their own customer ID.', $this->decodeJsonResponse($response)['detail'] ?? null);
        self::assertSame(0, $this->connection->fetchOne('SELECT COUNT(*) FROM orders'));
    }

    #[Test]
    public function an_admin_must_name_the_customer(): void
    {
        $response = $this->send('POST', '/v1/orders', ['lines' => [['productId' => $this->productId, 'quantity' => 1]]]);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame(['customerId' => ['This field is required.']], $this->decodeJsonResponse($response)['errors'] ?? null);
    }

    #[Test]
    public function a_customer_only_sees_their_own_orders(): void
    {
        $adasOrderId = $this->orderAs($this->ada);
        $gracesOrderId = $this->orderAs($this->grace);
        $this->accessToken = $this->ada['accessToken'];

        self::assertSame([$adasOrderId], $this->orderIdsIn($this->send('GET', '/v1/orders')));
        self::assertSame(200, $this->send('GET', '/v1/orders/' . $adasOrderId)->getStatusCode());
        self::assertSame(404, $this->send('GET', '/v1/orders/' . $gracesOrderId)->getStatusCode());

        $othersList = $this->send('GET', '/v1/orders?customerId=' . $this->grace['customerId']);
        self::assertSame(403, $othersList->getStatusCode());

        // An admin sees both, newest first.
        $this->accessToken = $this->adminAccessToken;
        self::assertSame([$gracesOrderId, $adasOrderId], $this->orderIdsIn($this->send('GET', '/v1/orders')));
    }

    #[Test]
    public function a_customer_places_and_cancels_their_own_order(): void
    {
        $orderId = $this->orderAs($this->ada);
        $this->accessToken = $this->ada['accessToken'];

        self::assertSame(200, $this->send('POST', '/v1/orders/' . $orderId . '/place')->getStatusCode());
        self::assertSame(200, $this->send('POST', '/v1/orders/' . $orderId . '/cancel')->getStatusCode());
    }

    #[Test]
    public function a_customer_cannot_place_another_customers_order(): void
    {
        $gracesOrderId = $this->orderAs($this->grace);
        $this->accessToken = $this->ada['accessToken'];

        // The failing use case is the test's last request (see DatabaseHttpTestCase).
        $response = $this->send('POST', '/v1/orders/' . $gracesOrderId . '/place');

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('draft', $this->connection->fetchOne('SELECT status FROM orders WHERE id = ?', [$gracesOrderId]));
    }

    #[Test]
    public function a_customer_cannot_cancel_another_customers_order(): void
    {
        $gracesOrderId = $this->orderAs($this->grace);
        $this->accessToken = $this->ada['accessToken'];

        $response = $this->send('POST', '/v1/orders/' . $gracesOrderId . '/cancel');

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('draft', $this->connection->fetchOne('SELECT status FROM orders WHERE id = ?', [$gracesOrderId]));
    }

    /**
     * Creates a draft order as this customer and returns its ID.
     *
     * @param array{accessToken: string, customerId: string} $customer
     */
    private function orderAs(array $customer): string
    {
        $this->accessToken = $customer['accessToken'];

        return self::idOf($this->postCreated('/v1/orders', ['lines' => [['productId' => $this->productId, 'quantity' => 1]]]));
    }

    /**
     * @return list<string>
     */
    private function orderIdsIn(ResponseInterface $response): array
    {
        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $data = $this->decodeJsonResponse($response)['data'] ?? null;
        self::assertIsArray($data);

        return array_values(array_map(static function (mixed $order): string {
            self::assertIsArray($order);

            return self::idOf($order);
        }, $data));
    }

    /**
     * @param array<mixed>|null $body
     */
    private function send(string $method, string $uri, ?array $body = null): ResponseInterface
    {
        return $this->app->handle($this->createRequest($method, $uri, $body));
    }
}
