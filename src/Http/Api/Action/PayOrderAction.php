<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Order\PayOrder;
use Makamay\StockFlow\Http\Api\Request\OrderIdFromPath;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\OrderResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * POST /v1/orders/{id}/pay: marks a placed order as paid. No body.
 *
 * Success: 200 with the order.
 * Errors: 409 when the order is not placed, 404 for an unknown order.
 */
final readonly class PayOrderAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private PayOrder $payOrder,
    ) {}

    /**
     * @param array<string, string> $args route placeholders, here "id"
     */
    public function __invoke(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $order = $this->payOrder->handle(OrderIdFromPath::read($request, $args));

        return $this->json->write($response, OrderResponse::fromOrder($order));
    }
}
