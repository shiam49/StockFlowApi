<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Customer\CustomerNotFoundException;
use Makamay\StockFlow\Application\Order\CreateOrder;
use Makamay\StockFlow\Application\Order\InvalidOrderLinesException;
use Makamay\StockFlow\Http\Api\Request\CreateOrderRequest;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\OrderResponse;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * POST /v1/orders: creates a draft order with its lines. Body: see
 * CreateOrderRequest.
 *
 * 201 with the new order and a Location header. An invalid body, an unknown
 * customer, and products that don't exist or can't be ordered are all 422
 * field errors: the IDs are values in the body, not in the URL.
 */
final readonly class CreateOrderAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private CreateOrder $createOrder,
    ) {}

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $input = CreateOrderRequest::fromParsedBody($request->getParsedBody());

        try {
            $order = $this->createOrder->handle($input->customerId, $input->lines);
        } catch (CustomerNotFoundException) {
            throw ValidationException::withErrors(['customerId' => ['This customer does not exist.']]);
        } catch (InvalidOrderLinesException $exception) {
            $errors = [];
            foreach ($exception->problems() as $position => $message) {
                $errors['lines.' . $position . '.productId'] = [$message];
            }

            throw ValidationException::withErrors($errors);
        }

        return $this->json->write($response, OrderResponse::fromOrder($order), 201)
            ->withHeader('Location', '/v1/orders/' . $order->id()->value);
    }
}
