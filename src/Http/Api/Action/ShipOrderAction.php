<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Order\ShipOrder;
use Makamay\StockFlow\Http\Api\Request\OrderIdFromPath;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\OrderResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * POST /v1/orders/{id}/ship: ships a paid order. No body.
 *
 * Its reserved units leave the stock: on hand and reserved go down, and a
 * "shipped" stock movement is recorded for each line.
 *
 * Success: 200 with the order.
 * Errors: 409 when the order is not paid, 404 for an unknown order.
 */
final readonly class ShipOrderAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private ShipOrder $shipOrder,
    ) {}

    /**
     * @param array<string, string> $args route placeholders, here "id"
     */
    public function __invoke(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $order = $this->shipOrder->handle(OrderIdFromPath::read($request, $args));

        return $this->json->write($response, OrderResponse::fromOrder($order));
    }
}
