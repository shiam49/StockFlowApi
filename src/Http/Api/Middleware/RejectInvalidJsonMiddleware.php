<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Exception\HttpBadRequestException;

/**
 * Answers 400 Bad Request when a JSON request has a body that is not a
 * JSON object or array. Without this, Slim's body parsing middleware hands
 * the action null, and every action would have to check for it.
 *
 * Runs right after Slim's body parsing middleware. An empty body is allowed:
 * actions that need data report what is missing themselves.
 */
final class RejectInvalidJsonMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (
            $this->isJsonRequest($request)
            && $request->getParsedBody() === null
            && trim((string) $request->getBody()) !== ''
        ) {
            throw new HttpBadRequestException($request, 'The request body must be a valid JSON object or array.');
        }

        return $handler->handle($request);
    }

    /**
     * Same rule as Slim's body parser: application/json, or any "+json"
     * media type such as application/merge-patch+json.
     */
    private function isJsonRequest(ServerRequestInterface $request): bool
    {
        $mediaType = strtolower(trim(explode(';', $request->getHeaderLine('Content-Type'))[0]));

        return $mediaType === 'application/json' || str_ends_with($mediaType, '+json');
    }
}
