<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Response;

use JsonSerializable;
use Psr\Http\Message\ResponseInterface;

/**
 * Writes JSON responses, so actions do not repeat json_encode, flags and headers
 *
 * Error responses are written by HttpErrorHandler, not here.
 */
final class JsonResponseWriter
{
    /**
     * @param array<mixed>|JsonSerializable $data
     */
    public function write(ResponseInterface $response, array|JsonSerializable $data, int $status = 200): ResponseInterface
    {
        $response->getBody()->write(json_encode(
            $data,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION,
        ));

        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json');
    }
}
