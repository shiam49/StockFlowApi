<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Order\CancelOrder;
use Makamay\StockFlow\Http\Api\Request\AuthenticatedUserFromRequest;
use Makamay\StockFlow\Http\Api\Request\CancelOrderRequest;
use Makamay\StockFlow\Http\Api\Request\OrderIdFromPath;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\OrderResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * POST /v1/orders/{id}/cancel: cancels an order that isn't shipped yet and
 * releases its reserved stock. Optional body: {"reason": "..."}.
 *
 * Success: 200 with the order.
 * Errors: 409 when the order is shipped or already cancelled, 422 for an
 * invalid reason, 404 for an unknown order, or another customer's.
 */
final readonly class CancelOrderAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private CancelOrder $cancelOrder,
    ) {}

    /**
     * @param array<string, string> $args route placeholders, here "id"
     */
    public function __invoke(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $caller = AuthenticatedUserFromRequest::read($request);
        $id = OrderIdFromPath::read($request, $args);
        $input = CancelOrderRequest::fromParsedBody($request->getParsedBody());

        $order = $this->cancelOrder->handle($caller, $id, $input->reason);

        return $this->json->write($response, OrderResponse::fromOrder($order));
    }
}
