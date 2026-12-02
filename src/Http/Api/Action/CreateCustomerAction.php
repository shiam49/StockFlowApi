<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Customer\CreateCustomer;
use Makamay\StockFlow\Http\Api\Request\CreateCustomerRequest;
use Makamay\StockFlow\Http\Api\Response\CustomerResponse;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * POST /v1/customers. Body: see CreateCustomerRequest.
 *
 * 201 with the new customer. Errors are thrown and turned into problem
 * details by HttpErrorHandler: 422 for an invalid body, 409 when the email
 * address is already used by another customer.
 */
final readonly class CreateCustomerAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private CreateCustomer $createCustomer,
    ) {}

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $input = CreateCustomerRequest::fromParsedBody($request->getParsedBody());

        $customer = $this->createCustomer->handle($input->name, $input->email);

        return $this->json->write($response, CustomerResponse::fromCustomer($customer), 201);
    }
}
