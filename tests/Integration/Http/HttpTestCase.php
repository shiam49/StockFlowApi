<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Factory\StreamFactory;

/**
 * Base class for HTTP endpoint tests, like tests/TestCase.php in the
 * official Slim Skeleton. Requests go through the real app (middleware,
 * routing, container) without a web server.
 */
abstract class HttpTestCase extends TestCase
{
    // Sent as "Authorization: Bearer <token>" by createRequest() when set.
    protected ?string $accessToken = null;

    /**
     * A fresh app per call, so tests do not share state.
     *
     * @return App<ContainerInterface>
     */
    protected function createApp(): App
    {
        /** @var App<ContainerInterface> $app */
        $app = require dirname(__DIR__, 3) . '/config/app.php';

        return $app;
    }

    /**
     * An array body is sent as JSON; a string body is sent as-is
     * (useful for testing invalid JSON). $accessToken, when set, is sent
     * in the Authorization header.
     *
     * @param array<mixed>|string|null $body
     * @param array<string, mixed> $serverParams
     */
    protected function createRequest(string $method, string $uri, array|string|null $body = null, array $serverParams = []): ServerRequestInterface
    {
        $request = (new ServerRequestFactory())
            ->createServerRequest($method, $uri, $serverParams)
            ->withHeader('Accept', 'application/json');

        if ($this->accessToken !== null) {
            $request = $request->withHeader('Authorization', 'Bearer ' . $this->accessToken);
        }

        if ($body === null) {
            return $request;
        }

        $json = is_array($body) ? json_encode($body, JSON_THROW_ON_ERROR) : $body;

        return $request
            ->withHeader('Content-Type', 'application/json')
            ->withBody((new StreamFactory())->createStream($json));
    }

    /**
     * Checks that the response is JSON (normal or error response) and
     * returns it decoded.
     *
     * @return array<mixed>
     */
    protected function decodeJsonResponse(ResponseInterface $response): array
    {
        self::assertContains(
            $response->getHeaderLine('Content-Type'),
            ['application/json', 'application/problem+json'],
        );

        $data = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }
}
