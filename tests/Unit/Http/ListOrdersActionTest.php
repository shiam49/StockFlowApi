<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Application\Order\ListOrders;
use Makamay\StockFlow\Application\User\AuthenticatedUser;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Domain\Order\OrderId;
use Makamay\StockFlow\Domain\User\UserId;
use Makamay\StockFlow\Http\Api\Action\ListOrdersAction;
use Makamay\StockFlow\Http\Api\Middleware\AuthenticationMiddleware;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\OrderResponse;
use Makamay\StockFlow\Tests\Unit\Application\Order\InMemoryOrderRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class ListOrdersActionTest extends TestCase
{
    #[Test]
    public function it_returns_pages_of_orders_newest_first_with_a_cursor_for_the_next(): void
    {
        $customer = new Customer(CustomerId::generate(), 'Ada Lovelace', Email::fromString('ada@example.com'));
        $orders = new InMemoryOrderRepository();
        // UUID v7 IDs created one after another are in creation order.
        $all = [];
        foreach ([1, 2, 3] as $ignored) {
            $all[] = new Order(OrderId::generate(), $customer, 'EUR');
        }
        foreach ($all as $order) {
            $orders->save($order);
        }
        $action = new ListOrdersAction(new JsonResponseWriter(), new ListOrders($orders));

        $first = self::call($action, ['limit' => '2']);
        self::assertSame([OrderResponse::fromOrder($all[2]), OrderResponse::fromOrder($all[1])], $first['data'] ?? null);
        $nextCursor = $first['nextCursor'] ?? null;
        self::assertIsString($nextCursor);

        $second = self::call($action, ['limit' => '2', 'cursor' => $nextCursor]);
        self::assertSame(['data' => [OrderResponse::fromOrder($all[0])], 'nextCursor' => null], $second);
    }

    /**
     * @param array<string, string> $query
     *
     * @return array<mixed> the decoded response body
     */
    private static function call(ListOrdersAction $action, array $query): array
    {
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/v1/orders')
            ->withQueryParams($query)
            ->withAttribute(AuthenticationMiddleware::ATTRIBUTE, AuthenticatedUser::admin(UserId::generate()));
        $response = $action($request, (new ResponseFactory())->createResponse());
        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($body);

        return $body;
    }
}
