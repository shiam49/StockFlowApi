<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Customer\CustomerNotFoundException;
use Makamay\StockFlow\Application\Order\CreateOrder;
use Makamay\StockFlow\Application\Order\IdempotencyKeyReusedException;
use Makamay\StockFlow\Application\Order\InvalidOrderLinesException;
use Makamay\StockFlow\Http\Api\Request\AuthenticatedUserFromRequest;
use Makamay\StockFlow\Http\Api\Request\CreateOrderRequest;
use Makamay\StockFlow\Http\Api\Request\IdempotencyKeyHeader;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\OrderResponse;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * POST /v1/orders: creates a draft order. The body is described in
 * CreateOrderRequest.
 *
 * Success: 201 with the order and a Location header.
 *
 * Errors: 422 when the body is invalid, the customer doesn't exist, or a
 * product doesn't exist or can't be ordered. (Not 404: these IDs come from
 * the body, not the URL.)
 *
 * Idempotency-Key header (optional): send the same key again to retry
 * safely. Same key and same body: you get the first order back (201, with
 * "Idempotent-Replayed: true"), no new order is created. Same key with a
 * different body: 422.
 */
final readonly class CreateOrderAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private CreateOrder $createOrder,
    ) {}

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $caller = AuthenticatedUserFromRequest::read($request);
        $idempotencyKey = IdempotencyKeyHeader::read($request);
        $input = CreateOrderRequest::fromParsedBody($request->getParsedBody());

        // Customers order for themselves; admins must provide the customer's ID.
        $customerId = $input->customerId
            ?? $caller->customerId
            ?? throw ValidationException::withErrors(['customerId' => ['This field is required.']]);

        try {
            $result = $this->createOrder->handle($caller, $customerId, $input->lines, $idempotencyKey);
        } catch (CustomerNotFoundException) {
            throw ValidationException::withErrors(['customerId' => ['This customer does not exist.']]);
        } catch (InvalidOrderLinesException $exception) {
            $errors = [];
            foreach ($exception->problems() as $position => $message) {
                $errors['lines.' . $position . '.productId'] = [$message];
            }

            throw ValidationException::withErrors($errors);
        } catch (IdempotencyKeyReusedException) {
            throw ValidationException::withErrors(
                [IdempotencyKeyHeader::NAME => ['This key was already used for a different order.']],
                'The request headers are invalid.',
            );
        }

        $order = $result->order;
        $response = $this->json->write($response, OrderResponse::fromOrder($order), 201)
            ->withHeader('Location', '/v1/orders/' . $order->id()->value);

        return $result->replayed ? $response->withHeader('Idempotent-Replayed', 'true') : $response;
    }
}
