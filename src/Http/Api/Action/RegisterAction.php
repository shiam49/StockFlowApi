<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\User\RegisterUser;
use Makamay\StockFlow\Http\Api\Request\RegisterRequest;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\UserResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * POST /v1/register. Body: see RegisterRequest.
 *
 * Success: 201 with the new user (role "customer").
 * Errors: 422 for an invalid body, 409 when the email is already registered.
 */
final readonly class RegisterAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private RegisterUser $registerUser,
    ) {}

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $input = RegisterRequest::fromParsedBody($request->getParsedBody());

        $user = $this->registerUser->handle($input->name, $input->email, $input->password);

        return $this->json->write($response, UserResponse::fromUser($user), 201);
    }
}
