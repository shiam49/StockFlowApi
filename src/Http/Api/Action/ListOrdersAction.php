<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Order\ListOrders;
use Makamay\StockFlow\Http\Api\Pagination\Cursor;
use Makamay\StockFlow\Http\Api\Request\AuthenticatedUserFromRequest;
use Makamay\StockFlow\Http\Api\Request\ListOrdersRequest;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\OrderResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * GET /v1/orders?customerId=<uuid>&status=placed&limit=20&cursor=<token>
 *
 * Success: 200 with {"data": [...], "nextCursor": "<token>" | null}: one page
 * of matching orders, newest first, each in the OrderResponse shape.
 * A customer only gets their own orders (customerId may be left out).
 * Errors: 422 for invalid parameters, 403 when a customer asks for
 * another customer's orders.
 */
final readonly class ListOrdersAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private ListOrders $listOrders,
    ) {}

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $input = ListOrdersRequest::fromQueryParams($request->getQueryParams());

        // One order more than the page size tells whether a next page
        // exists, without a COUNT query.
        $orders = $this->listOrders->handle(
            AuthenticatedUserFromRequest::read($request),
            $input->filter,
            $input->limit + 1,
            $input->before,
        );
        $page = array_slice($orders, 0, $input->limit);

        $nextCursor = null;
        if (count($orders) > $input->limit) {
            $nextCursor = Cursor::encode($orders[$input->limit - 1]->id()->value);
        }

        return $this->json->write($response, [
            'data' => array_map(OrderResponse::fromOrder(...), $page),
            'nextCursor' => $nextCursor,
        ]);
    }
}
