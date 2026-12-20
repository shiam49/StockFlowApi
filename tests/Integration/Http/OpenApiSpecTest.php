<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Yaml\Yaml;

/**
 * Keeps docs/openapi.yaml in step with the code: every route is
 * documented, every documented operation exists, and the spec says
 * correctly which operations need an access token.
 */
final class OpenApiSpecTest extends HttpTestCase
{
    private const string SPEC = __DIR__ . '/../../../docs/openapi.yaml';

    private const array HTTP_METHODS = ['get', 'post', 'put', 'patch', 'delete'];

    // Any UUID: the token check happens before the ID is looked up.
    private const string SOME_ID = '0193c8e0-7a2b-7c41-9f3e-2b6d4a1c5e01';

    #[Test]
    public function every_route_is_documented_and_every_documented_operation_exists(): void
    {
        $routes = [];

        foreach ($this->createApp()->getRouteCollector()->getRoutes() as $route) {
            foreach ($route->getMethods() as $method) {
                $routes[] = $method . ' ' . $route->getPattern();
            }
        }

        $documented = array_keys(self::operations());

        sort($routes);
        sort($documented);
        self::assertSame($routes, $documented);
    }

    #[Test]
    public function every_reference_in_the_spec_points_to_an_existing_component(): void
    {
        $spec = self::spec();
        $references = [];
        array_walk_recursive($spec, static function (mixed $value, int|string $key) use (&$references): void {
            if ($key === '$ref' && is_string($value)) {
                $references[] = $value;
            }
        });

        self::assertNotEmpty($references);

        foreach (array_unique($references) as $reference) {
            $target = $spec;

            foreach (explode('/', substr($reference, 2)) as $part) {
                self::assertIsArray($target, $reference);
                self::assertArrayHasKey($part, $target, sprintf('%s does not exist.', $reference));
                $target = $target[$part];
            }
        }
    }

    /**
     * Operations that need a token answer 401 without one. Runs without
     * MySQL: the authentication middleware answers before any action.
     */
    #[Test]
    #[DataProvider('securedOperations')]
    public function an_operation_documented_as_secured_answers_401_without_a_token(string $method, string $path): void
    {
        $response = $this->createApp()->handle($this->createRequest($method, $path));

        self::assertSame(401, $response->getStatusCode(), (string) $response->getBody());
    }

    /**
     * Public operations don't ask for a token. These requests reach the
     * actions, so this test needs MySQL and Redis (no data is written:
     * the bodies are empty, so the writes stop at validation).
     */
    #[Test]
    #[DataProvider('publicOperations')]
    public function an_operation_documented_as_public_does_not_ask_for_a_token(string $method, string $path): void
    {
        $response = $this->createApp()->handle($this->createRequest($method, $path));

        self::assertNotSame(401, $response->getStatusCode(), (string) $response->getBody());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function securedOperations(): iterable
    {
        return self::operationsWhere(secured: true);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function publicOperations(): iterable
    {
        return self::operationsWhere(secured: false);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    private static function operationsWhere(bool $secured): iterable
    {
        foreach (self::operations() as $name => $isSecured) {
            if ($isSecured === $secured) {
                [$method, $path] = explode(' ', $name, 2);

                yield $name => [$method, str_replace('{id}', self::SOME_ID, $path)];
            }
        }
    }

    /**
     * "METHOD /path" => whether it needs a token. An operation needs one
     * unless it sets "security: []" (the spec requires a token by default).
     *
     * @return array<string, bool>
     */
    private static function operations(): array
    {
        $paths = self::spec()['paths'] ?? null;
        self::assertIsArray($paths);
        $operations = [];

        foreach ($paths as $path => $item) {
            self::assertIsArray($item);

            foreach (self::HTTP_METHODS as $method) {
                $operation = $item[$method] ?? null;

                if (is_array($operation)) {
                    $operations[strtoupper($method) . ' ' . $path] = ($operation['security'] ?? null) !== [];
                }
            }
        }

        return $operations;
    }

    /**
     * @return array<mixed>
     */
    private static function spec(): array
    {
        $spec = Yaml::parseFile(self::SPEC);
        self::assertIsArray($spec);

        return $spec;
    }
}
