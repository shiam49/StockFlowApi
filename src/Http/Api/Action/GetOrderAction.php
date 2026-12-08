<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Order\GetOrder;
use Makamay\StockFlow\Http\Api\Request\AuthenticatedUserFromRequest;
use Makamay\StockFlow\Http\Api\Request\OrderIdFromPath;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\OrderResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * GET /v1/orders/{id}: one order with its lines.
 *
 * Success: 200 with the order.
 * Errors: 404 for an unknown order, and for a customer asking for
 * another customer's order.
 */
final readonly class GetOrderAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private GetOrder $getOrder,
    ) {}

    /**
     * @param array<string, string> $args route placeholders, here "id"
     */
    public function __invoke(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $order = $this->getOrder->handle(
            AuthenticatedUserFromRequest::read($request),
            OrderIdFromPath::read($request, $args),
        );

        return $this->json->write($response, OrderResponse::fromOrder($order));
    }
}
