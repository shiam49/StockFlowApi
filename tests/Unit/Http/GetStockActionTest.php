<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Http;

use Makamay\StockFlow\Application\Inventory\StockItemNotFoundException;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Inventory\StockItem;
use Makamay\StockFlow\Domain\Inventory\StockMovementReason;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use Makamay\StockFlow\Http\Api\Action\GetStockAction;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Tests\Unit\Application\Inventory\InMemoryStockItemRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Slim\Exception\HttpNotFoundException;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class GetStockActionTest extends TestCase
{
    private InMemoryStockItemRepository $stockItems;

    protected function setUp(): void
    {
        $this->stockItems = new InMemoryStockItemRepository();
    }

    #[Test]
    public function it_returns_the_quantities(): void
    {
        $stockItem = new StockItem(new Product(
            ProductId::generate(),
            Sku::fromString('TSH-BLK-M'),
            'Black T-shirt, size M',
            new Money(1999, 'EUR'),
            new Category(CategoryId::generate(), 'Clothing'),
        ));
        $stockItem->adjust(12, StockMovementReason::Received);
        $this->stockItems->save($stockItem);

        $response = $this->get($stockItem->productId()->value);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            ['productId' => $stockItem->productId()->value, 'onHand' => 12, 'reserved' => 0, 'available' => 12],
            json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR),
        );
    }

    #[Test]
    public function an_unknown_product_throws_stock_item_not_found(): void
    {
        $this->expectException(StockItemNotFoundException::class);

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
        $action = new GetStockAction(new JsonResponseWriter(), $this->stockItems);
        $request = (new ServerRequestFactory())->createServerRequest('GET', '/v1/products/' . $id . '/stock');

        return $action($request, (new ResponseFactory())->createResponse(), ['id' => $id]);
    }
}
