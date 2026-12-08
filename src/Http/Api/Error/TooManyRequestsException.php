<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Error;

use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpTooManyRequestsException;

/**
 * A client sent too many requests. HttpErrorHandler answers with 429 and
 * a Retry-After header with the seconds to wait.
 */
final class TooManyRequestsException extends HttpTooManyRequestsException
{
    public function __construct(
        ServerRequestInterface $request,
        public readonly int $retryAfterSeconds,
    ) {
        parent::__construct($request, 'Too many requests. Try again later.');
    }
}
