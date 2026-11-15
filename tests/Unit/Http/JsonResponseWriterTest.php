<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use JsonSerializable;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ResponseFactory;

final class JsonResponseWriterTest extends TestCase
{
    #[Test]
    public function it_writes_data_as_json_with_status_200(): void
    {
        $response = (new JsonResponseWriter())->write((new ResponseFactory())->createResponse(), ['status' => 'ok']);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/json', $response->getHeaderLine('Content-Type'));
        self::assertSame('{"status":"ok"}', (string) $response->getBody());
    }

    #[Test]
    public function it_uses_the_given_status_code(): void
    {
        $response = (new JsonResponseWriter())->write((new ResponseFactory())->createResponse(), ['id' => 7], 201);

        self::assertSame(201, $response->getStatusCode());
    }

    #[Test]
    public function slashes_unicode_and_decimals_are_kept_readable(): void
    {
        $response = (new JsonResponseWriter())->write(
            (new ResponseFactory())->createResponse(),
            ['url' => '/v1/products', 'name' => 'Müsli', 'price' => 10.0],
        );

        self::assertSame('{"url":"/v1/products","name":"Müsli","price":10.0}', (string) $response->getBody());
    }

    #[Test]
    public function it_accepts_json_serializable_objects(): void
    {
        $data = new class implements JsonSerializable {
            /**
             * @return array<string, string>
             */
            public function jsonSerialize(): array
            {
                return ['sku' => 'SKU-1'];
            }
        };

        $response = (new JsonResponseWriter())->write((new ResponseFactory())->createResponse(), $data);

        self::assertSame('{"sku":"SKU-1"}', (string) $response->getBody());
    }
}
