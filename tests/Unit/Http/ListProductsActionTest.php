<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use Makamay\StockFlow\Http\Api\Action\ListProductsAction;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\ProductResponse;
use Makamay\StockFlow\Tests\Unit\Application\Product\InMemoryProductRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class ListProductsActionTest extends TestCase
{
    #[Test]
    public function it_returns_the_matching_products_oldest_first_inside_data(): void
    {
        $clothing = new Category(CategoryId::generate(), 'Clothing');
        $office = new Category(CategoryId::generate(), 'Office supplies');

        // UUID v7 IDs created one after another are in creation order.
        $shirt = self::product('TSH-BLK-M', $clothing);
        $pen = self::product('PEN-BLU', $office);
        $socks = self::product('SCK-WHT-L', $clothing);

        $products = new InMemoryProductRepository();
        foreach ([$socks, $pen, $shirt] as $product) {
            $products->save($product);
        }

        $action = new ListProductsAction(new JsonResponseWriter(), $products);
        $request = (new ServerRequestFactory())
            ->createServerRequest('GET', '/v1/products')
            ->withQueryParams(['categoryId' => $clothing->id()->value]);

        $response = $action($request, (new ResponseFactory())->createResponse());

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            ['data' => [ProductResponse::fromProduct($shirt), ProductResponse::fromProduct($socks)], 'nextCursor' => null],
            json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR),
        );
    }

    #[Test]
    public function it_returns_one_page_and_a_cursor_for_the_next(): void
    {
        $category = new Category(CategoryId::generate(), 'Clothing');
        $products = new InMemoryProductRepository();
        $all = [];
        foreach (['AAA-1', 'BBB-2', 'CCC-3'] as $sku) {
            $all[] = self::product($sku, $category);
        }
        foreach ($all as $product) {
            $products->save($product);
        }
        $action = new ListProductsAction(new JsonResponseWriter(), $products);

        $first = self::call($action, ['limit' => '2']);
        self::assertSame([ProductResponse::fromProduct($all[0]), ProductResponse::fromProduct($all[1])], $first['data'] ?? null);
        $nextCursor = $first['nextCursor'] ?? null;
        self::assertIsString($nextCursor);

        $second = self::call($action, ['limit' => '2', 'cursor' => $nextCursor]);
        self::assertSame(['data' => [ProductResponse::fromProduct($all[2])], 'nextCursor' => null], $second);
    }

    /**
     * @param array<string, string> $query
     *
     * @return array<mixed> the decoded response body
     */
    private static function call(ListProductsAction $action, array $query): array
    {
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/v1/products')->withQueryParams($query);
        $body = json_decode((string) $action($request, (new ResponseFactory())->createResponse())->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($body);

        return $body;
    }

    private static function product(string $sku, Category $category): Product
    {
        return new Product(ProductId::generate(), Sku::fromString($sku), $sku, new Money(1000, 'EUR'), $category);
    }
}
