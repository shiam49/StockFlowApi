<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Error;

use Psr\Http\Message\ResponseInterface;
use Slim\Exception\HttpException;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Handlers\ErrorHandler;

/**
 * Turns every exception into a JSON error response in the
 * RFC 9457 "Problem Details" format (application/problem+json):
 *
 *     {"type": "about:blank", "title": "Not Found", "status": 404, "detail": "Not found."}
 *
 * Logging (when logErrors is true in config/app.php): only server errors (5xx) are logged,
 */
final class HttpErrorHandler extends ErrorHandler
{
    protected function writeToErrorLog(): void
    {
        if ($this->statusCode < 500) {
            return;
        }

        $this->logger->error($this->exception->getMessage(), [
            'exception' => $this->exception,
            'method' => $this->request->getMethod(),
            'uri' => (string) $this->request->getUri(),
        ]);
    }

    protected function respond(): ResponseInterface
    {
        $exception = $this->exception;

        $response = $this->responseFactory
            ->createResponse($this->statusCode)
            ->withHeader('Content-Type', 'application/problem+json');

        $problem = [
            'type' => 'about:blank',
            'title' => $response->getReasonPhrase(),
            'status' => $this->statusCode,
        ];

        // HTTP exceptions carry a message meant for the client. Any other
        // exception is a bug, and its message could leak internals.
        if ($exception instanceof HttpException) {
            $problem['detail'] = $exception->getMessage();
        }

        // Only in debug mode (APP_DEBUG=true), never in production.
        if ($this->displayErrorDetails) {
            $problem['exception'] = [
                'class' => $exception::class,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ];
        }

        // HTTP requires a 405 response to list the allowed methods.
        if ($exception instanceof HttpMethodNotAllowedException) {
            $response = $response->withHeader('Allow', implode(', ', $exception->getAllowedMethods()));
        }

        $response->getBody()->write(
            json_encode($problem, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
        );

        return $response;
    }
}
