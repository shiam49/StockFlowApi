<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use Faker\Factory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Checks that JSON request bodies reach actions already decoded, and that
 * bodies which are not a JSON object or array are rejected with 400.
 * A test-only route echoes back what $request->getParsedBody() returns.
 */
final class BodyParsingTest extends HttpTestCase
{
    #[Test]
    public function json_body_is_decoded_into_an_array(): void
    {
        // Random product data: the middleware must decode any valid JSON,
        // not just one hard-coded example.
        $faker = Factory::create();
        $product = [
            'name' => $faker->words(3, true),
            'sku' => $faker->bothify('SKU-####-??'),
            'price' => $faker->numberBetween(100, 100_000),
            'quantity' => $faker->numberBetween(0, 500),
        ];

        $response = $this->postToEchoRoute($product);

        self::assertSame($product, $this->decodeJsonResponse($response));
    }

    #[Test]
    #[DataProvider('invalidJsonBodies')]
    public function invalid_json_body_returns_400_problem_details(string $body): void
    {
        $response = $this->postToEchoRoute($body);

        self::assertSame(400, $response->getStatusCode());

        $problem = $this->decodeJsonResponse($response);
        self::assertSame('Bad Request', $problem['title']);
        self::assertSame('The request body must be a valid JSON object or array.', $problem['detail']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidJsonBodies(): iterable
    {
        yield 'broken JSON' => ['{not valid json'];
        yield 'JSON string instead of object' => ['"just a string"'];
        yield 'JSON number instead of object' => ['42'];
    }

    #[Test]
    public function empty_json_body_reaches_the_action_as_null(): void
    {
        $response = $this->postToEchoRoute('');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('null', (string) $response->getBody());
    }

    /**
     * @param array<mixed>|string $body
     */
    private function postToEchoRoute(array|string $body): ResponseInterface
    {
        $app = $this->createApp();

        // Not static: Slim binds route closures to the container.
        $app->post('/test/echo-body', function (ServerRequestInterface $request, ResponseInterface $response): ResponseInterface {
            $response->getBody()->write(json_encode($request->getParsedBody(), JSON_THROW_ON_ERROR));

            return $response->withHeader('Content-Type', 'application/json');
        });

        return $app->handle($this->createRequest('POST', '/test/echo-body', $body));
    }
}
