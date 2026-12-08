<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Order\InsufficientStockForOrderException;
use Makamay\StockFlow\Application\Order\PlaceOrder;
use Makamay\StockFlow\Http\Api\Error\FieldConflictException;
use Makamay\StockFlow\Http\Api\Request\AuthenticatedUserFromRequest;
use Makamay\StockFlow\Http\Api\Request\OrderIdFromPath;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\OrderResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * POST /v1/orders/{id}/place: places a draft order and reserves its stock.
 * No body.
 *
 * 200 with the order. 409 when it is not a draft, or when lines ask for more
 * than is available (every short line as a field error, e.g.
 * "lines.0.productId"). 404 for an unknown order, or another customer's.
 */
final readonly class PlaceOrderAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private PlaceOrder $placeOrder,
    ) {}

    /**
     * @param array<string, string> $args route placeholders, here "id"
     */
    public function __invoke(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $caller = AuthenticatedUserFromRequest::read($request);
        $id = OrderIdFromPath::read($request, $args);

        try {
            $order = $this->placeOrder->handle($caller, $id);
        } catch (InsufficientStockForOrderException $exception) {
            $errors = [];
            foreach ($exception->problems() as $position => $message) {
                $errors['lines.' . $position . '.productId'] = [$message];
            }

            throw FieldConflictException::withErrors($errors, $exception->getMessage());
        }

        return $this->json->write($response, OrderResponse::fromOrder($order));
    }
}
