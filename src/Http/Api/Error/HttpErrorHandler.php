<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Error;

use Makamay\StockFlow\Application\Exception\AccessDeniedException;
use Makamay\StockFlow\Application\Exception\AuthenticationException;
use Makamay\StockFlow\Application\Exception\ConflictException;
use Makamay\StockFlow\Application\Exception\NotFoundException;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;
use Psr\Http\Message\ResponseInterface;
use Slim\Exception\HttpException;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Handlers\ErrorHandler;
use Throwable;

/**
 * Converts exceptions into JSON error responses using RFC 9457.
 *
 * Slim handles its own status codes (404, 405, 500, etc.).
 * Application exceptions are mapped as follows:
 *
 * - Invalid request: 422 with field errors
 * - Not found: 404
 * - Login failed: 401 with WWW-Authenticate header
 * - Conflict: 409 with field errors when applicable
 *
 * Only server errors (5xx) are logged.
 * Logging is enabled via logErrors in config/app.php.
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
            $this->exception instanceof AuthenticationException => 401,
            $this->exception instanceof AccessDeniedException => 403,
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

        // Tells the client how many seconds to wait before trying again.
        if ($exception instanceof TooManyRequestsException) {
            $response = $response->withHeader('Retry-After', (string) $exception->retryAfterSeconds);
        }

        // HTTP requires a 401 response to say how to authenticate.
        if ($this->statusCode === 401) {
            $response = $response->withHeader('WWW-Authenticate', 'Bearer');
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
            || $exception instanceof AuthenticationException
            || $exception instanceof AccessDeniedException
            || $exception instanceof NotFoundException
            || $exception instanceof ConflictException;
    }
}
