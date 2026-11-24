<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Application\Product\ProductNotFoundException;
use Makamay\StockFlow\Application\Product\ProductReader;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use Makamay\StockFlow\Http\Api\Action\GetProductAction;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\ProductResponse;
use Makamay\StockFlow\Tests\Unit\Application\Product\InMemoryProductRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Slim\Exception\HttpNotFoundException;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class GetProductActionTest extends TestCase
{
    private InMemoryProductRepository $products;

    protected function setUp(): void
    {
        $this->products = new InMemoryProductRepository();
    }

    #[Test]
    public function it_returns_the_product(): void
    {
        $product = new Product(
            ProductId::generate(),
            Sku::fromString('TSH-BLK-M'),
            'Black T-shirt, size M',
            new Money(1999, 'EUR'),
            new Category(CategoryId::generate(), 'Clothing'),
        );
        $this->products->save($product);

        // Uppercase in the URL still finds it: IDs are compared in lowercase.
        $response = $this->get(strtoupper($product->id()->value));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            ProductResponse::fromProduct($product),
            json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR),
        );
    }

    #[Test]
    public function an_unknown_id_throws_product_not_found(): void
    {
        $this->expectException(ProductNotFoundException::class);

        $this->get(ProductId::generate()->value);
    }

    #[Test]
    public function an_id_that_is_not_a_uuid_throws_http_not_found(): void
    {
        $this->expectException(HttpNotFoundException::class);
        $this->expectExceptionMessage('Product "abc" was not found.');

        $this->get('abc');
    }

    private function get(string $id): ResponseInterface
    {
        $action = new GetProductAction(new JsonResponseWriter(), new ProductReader($this->products));
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/v1/products/' . $id);

        return $action($request, (new ResponseFactory())->createResponse(), ['id' => $id]);
    }
}
