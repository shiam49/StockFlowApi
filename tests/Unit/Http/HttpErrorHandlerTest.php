<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Application\Category\CategoryNameAlreadyExistsException;
use Makamay\StockFlow\Application\Category\CategoryNotFoundException;
use Makamay\StockFlow\Application\User\ActingForOtherCustomerException;
use Makamay\StockFlow\Application\User\InvalidCredentialsException;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Http\Api\Error\FieldConflictException;
use Makamay\StockFlow\Http\Api\Error\HttpErrorHandler;
use Makamay\StockFlow\Http\Api\Error\TooManyRequestsException;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Slim\CallableResolver;
use Slim\Exception\HttpNotFoundException;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Throwable;

/**
 * Checks what the error handler reveals with and without debug mode,
 * and what it logs.
 */
final class HttpErrorHandlerTest extends TestCase
{
    #[Test]
    public function exception_details_are_hidden_when_debug_is_off(): void
    {
        $body = $this->handle(new RuntimeException('Database password is wrong'), displayErrorDetails: false);

        self::assertSame(
            '{"type":"about:blank","title":"Internal Server Error","status":500}',
            $body,
        );
    }

    #[Test]
    public function exception_details_are_shown_when_debug_is_on(): void
    {
        $body = $this->handle(new RuntimeException('Database password is wrong'), displayErrorDetails: true);

        self::assertStringContainsString('"class":"RuntimeException"', $body);
        self::assertStringContainsString('"message":"Database password is wrong"', $body);
    }

    #[Test]
    public function server_error_is_logged_with_the_exception(): void
    {
        $exception = new RuntimeException('Database is down');
        $logs = new TestHandler();

        $this->handle($exception, displayErrorDetails: false, logs: $logs);

        self::assertTrue($logs->hasErrorThatContains('Database is down'));
        self::assertSame($exception, $logs->getRecords()[0]->context['exception']);
    }

    #[Test]
    public function client_error_is_not_logged(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/v1/missing');
        $logs = new TestHandler();

        $this->handle(new HttpNotFoundException($request), displayErrorDetails: false, logs: $logs);

        self::assertSame([], $logs->getRecords());
    }

    #[Test]
    public function validation_error_returns_422_with_the_errors_per_field(): void
    {
        $exception = ValidationException::withErrors(['name' => ['This field is required.']]);

        self::assertSame(
            '{"type":"about:blank","title":"Unprocessable Entity","status":422,'
            . '"detail":"The request body is invalid.","errors":{"name":["This field is required."]}}',
            $this->handle($exception, displayErrorDetails: false),
        );
    }

    #[Test]
    public function not_found_exception_returns_404_with_its_message(): void
    {
        $id = CategoryId::generate();

        self::assertSame(
            sprintf('{"type":"about:blank","title":"Not Found","status":404,"detail":"Category \"%s\" was not found."}', $id->value),
            $this->handle(CategoryNotFoundException::withId($id), displayErrorDetails: false),
        );
    }

    #[Test]
    public function conflict_exception_returns_409_with_its_message_and_is_not_logged(): void
    {
        $logs = new TestHandler();

        $body = $this->handle(CategoryNameAlreadyExistsException::withName('Office supplies'), displayErrorDetails: false, logs: $logs);

        self::assertSame(
            '{"type":"about:blank","title":"Conflict","status":409,"detail":"A category named \"Office supplies\" already exists."}',
            $body,
        );
        self::assertSame([], $logs->getRecords());
    }

    #[Test]
    public function field_conflict_returns_409_with_the_errors_per_field(): void
    {
        $exception = FieldConflictException::withErrors(
            ['lines.0.productId' => ['Requested 5, only 2 available.']],
            'Not enough stock to place the order.',
        );

        self::assertSame(
            '{"type":"about:blank","title":"Conflict","status":409,'
            . '"detail":"Not enough stock to place the order.",'
            . '"errors":{"lines.0.productId":["Requested 5, only 2 available."]}}',
            $this->handle($exception, displayErrorDetails: false),
        );
    }

    #[Test]
    public function authentication_exception_returns_401_with_a_bearer_challenge_and_is_not_logged(): void
    {
        $logs = new TestHandler();

        $response = $this->response(InvalidCredentialsException::create(), displayErrorDetails: false, logs: $logs);

        self::assertSame(401, $response->getStatusCode());
        self::assertSame('Bearer', $response->getHeaderLine('WWW-Authenticate'));
        self::assertSame(
            '{"type":"about:blank","title":"Unauthorized","status":401,"detail":"The email or password is wrong."}',
            (string) $response->getBody(),
        );
        self::assertSame([], $logs->getRecords());
    }

    #[Test]
    public function access_denied_returns_403_and_is_not_logged(): void
    {
        $logs = new TestHandler();

        $response = $this->response(ActingForOtherCustomerException::create(), displayErrorDetails: false, logs: $logs);

        self::assertSame(403, $response->getStatusCode());
        self::assertSame(
            '{"type":"about:blank","title":"Forbidden","status":403,"detail":"Customers may only use their own customer ID."}',
            (string) $response->getBody(),
        );
        self::assertSame([], $logs->getRecords());
    }

    #[Test]
    public function too_many_requests_returns_429_with_retry_after_and_is_not_logged(): void
    {
        $request = (new ServerRequestFactory())->createServerRequest('POST', '/v1/login');
        $logs = new TestHandler();

        $response = $this->response(new TooManyRequestsException($request, 42), displayErrorDetails: false, logs: $logs);

        self::assertSame(429, $response->getStatusCode());
        self::assertSame('42', $response->getHeaderLine('Retry-After'));
        self::assertSame(
            '{"type":"about:blank","title":"Too Many Requests","status":429,"detail":"Too many requests. Try again later."}',
            (string) $response->getBody(),
        );
        self::assertSame([], $logs->getRecords());
    }

    /**
     * The response body; see response().
     */
    private function handle(Throwable $exception, bool $displayErrorDetails, ?TestHandler $logs = null): string
    {
        return (string) $this->response($exception, $displayErrorDetails, $logs)->getBody();
    }

    /**
     * Calls the handler like Slim's error middleware does. Logging is on
     * only when a TestHandler is given to collect the log records.
     */
    private function response(Throwable $exception, bool $displayErrorDetails, ?TestHandler $logs = null): ResponseInterface
    {
        $logger = $logs === null ? null : new Logger('test', [$logs]);
        $handler = new HttpErrorHandler(new CallableResolver(), new ResponseFactory(), $logger);
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/v1/anything');

        $response = $handler($request, $exception, $displayErrorDetails, $logs !== null, false);

        self::assertSame('application/problem+json', $response->getHeaderLine('Content-Type'));

        return $response;
    }
}
