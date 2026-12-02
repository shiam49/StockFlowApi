<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Error;

use Makamay\StockFlow\Application\Exception\ConflictException;
use Makamay\StockFlow\Application\Exception\NotFoundException;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;
use Psr\Http\Message\ResponseInterface;
use Slim\Exception\HttpException;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Handlers\ErrorHandler;
use Throwable;

/**
 * Turns every exception into a JSON error response in the
 * RFC 9457 "Problem Details" format (application/problem+json):
 *
 *     {"type": "about:blank", "title": "Not Found", "status": 404, "detail": "Not found."}
 *
 * Extends Slim's handler, like the official Slim Skeleton, so Slim still
 * works out the status code for its own exceptions (404, 405, 500, ...).
 * The application's exceptions are mapped in determineStatusCode():
 * validation errors get 422 with an "errors" object (messages per field).
 *
 * Logging (when logErrors is true in config/app.php): only server errors
 * (5xx) are logged, as "error" with the exception in the context. Client
 * errors (4xx) are the client's mistake, not a problem in the app.
 */
final class HttpErrorHandler extends ErrorHandler
{
    protected function writeToErrorLog(): void
    {
        if ($this->statusCode < 500) {
            return;
        }

        // PSR-3 convention: pass the exception in the "exception" context key,
        // so Monolog prints its class, message, file and stack trace.
        $this->logger->error($this->exception->getMessage(), [
            'exception' => $this->exception,
            'method' => $this->request->getMethod(),
            'uri' => (string) $this->request->getUri(),
        ]);
    }

    /**
     * Maps the application's own exceptions to HTTP status codes, so actions
     * only handle the success case. Everything else is left to Slim
     * (HttpException codes, otherwise 500).
     */
    protected function determineStatusCode(): int
    {
        return match (true) {
            $this->exception instanceof ValidationException => 422,
            $this->exception instanceof NotFoundException => 404,
            $this->exception instanceof ConflictException => 409,
            default => parent::determineStatusCode(),
        };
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

        // These exceptions carry a message meant for the client. Any other
        // exception is a bug, and its message could leak internals.
        if ($this->isClientError($exception)) {
            $problem['detail'] = $exception->getMessage();
        }

        if ($exception instanceof ValidationException || $exception instanceof FieldConflictException) {
            $problem['errors'] = $exception->errors();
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

    private function isClientError(Throwable $exception): bool
    {
        return $exception instanceof HttpException
            || $exception instanceof ValidationException
            || $exception instanceof NotFoundException
            || $exception instanceof ConflictException;
    }
}
