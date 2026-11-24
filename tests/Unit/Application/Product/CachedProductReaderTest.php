<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Product;

use Makamay\StockFlow\Application\Product\CachedProductReader;
use Makamay\StockFlow\Application\Product\ProductNotFoundException;
use Makamay\StockFlow\Application\Product\ProductReader;
use Makamay\StockFlow\Application\Product\ProductViewDto;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use Makamay\StockFlow\Tests\Unit\Application\InMemoryCache;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * CachedProductReader around the real ProductReader, with an in-memory
 * repository and cache: no MySQL or Redis needed.
 */
final class CachedProductReaderTest extends TestCase
{
    private InMemoryProductRepository $products;

    private InMemoryCache $cache;

    private CachedProductReader $reader;

    protected function setUp(): void
    {
        $this->products = new InMemoryProductRepository();
        $this->cache = new InMemoryCache();
        $this->reader = new CachedProductReader(new ProductReader($this->products), $this->cache);
    }

    #[Test]
    public function a_miss_reads_the_product_and_caches_it_for_five_minutes(): void
    {
        $product = $this->saveProduct();
        $key = 'product:' . $product->id()->value;

        $view = $this->reader->get($product->id());

        self::assertEquals(ProductViewDto::fromProduct($product), $view);
        self::assertSame($view->toArray(), $this->cache->get($key));
        self::assertSame(300, $this->cache->ttlOf($key));
    }

    #[Test]
    public function a_hit_is_served_from_the_cache_without_reading_the_product(): void
    {
        $product = $this->saveProduct();
        $first = $this->reader->get($product->id());

        // The repository no longer knows the product, so only the cache can answer.
        $this->products->saved = [];

        self::assertEquals($first, $this->reader->get($product->id()));
    }

    #[Test]
    public function an_entry_with_an_unexpected_shape_is_read_again_and_replaced(): void
    {
        $product = $this->saveProduct();
        $key = CachedProductReader::cacheKey($product->id());
        $this->cache->set($key, ['id' => $product->id()->value], 300);

        $view = $this->reader->get($product->id());

        self::assertEquals(ProductViewDto::fromProduct($product), $view);
        self::assertSame($view->toArray(), $this->cache->get($key));
    }

    #[Test]
    public function an_unknown_product_is_not_cached(): void
    {
        $id = ProductId::generate();

        try {
            $this->reader->get($id);
            self::fail('Expected a ProductNotFoundException.');
        } catch (ProductNotFoundException) {
        }

        self::assertNull($this->cache->get(CachedProductReader::cacheKey($id)));
    }

    private function saveProduct(): Product
    {
        $product = new Product(
            ProductId::generate(),
            Sku::fromString('TSH-BLK-M'),
            'Black T-shirt, size M',
            new Money(1999, 'EUR'),
            new Category(CategoryId::generate(), 'Clothing'),
        );
        $this->products->save($product);

        return $product;
    }
}
