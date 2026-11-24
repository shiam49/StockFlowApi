<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Makamay\StockFlow\Application\Product\CachedProductReader;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use Makamay\StockFlow\Infrastructure\Doctrine\ProductCacheInvalidator;
use Makamay\StockFlow\Tests\Unit\Application\InMemoryCache;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Calls the listener the way Doctrine does (postUpdate per changed entity,
 * then postFlush), with an in-memory cache.
 */
final class ProductCacheInvalidatorTest extends TestCase
{
    private InMemoryCache $cache;

    private ProductCacheInvalidator $invalidator;

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->cache = new InMemoryCache();
        $this->invalidator = new ProductCacheInvalidator($this->cache);
        $this->entityManager = self::createStub(EntityManagerInterface::class);
    }

    #[Test]
    public function it_deletes_the_cache_entry_of_an_updated_product_when_the_flush_ends(): void
    {
        $product = self::product();
        $key = CachedProductReader::cacheKey($product->id());
        $this->cache->set($key, ['name' => 'Old name'], 300);

        $this->invalidator->postUpdate(new PostUpdateEventArgs($product, $this->entityManager));
        self::assertNotNull($this->cache->get($key), 'Not deleted before the flush has ended.');

        $this->invalidator->postFlush(new PostFlushEventArgs($this->entityManager));
        self::assertNull($this->cache->get($key));
    }

    #[Test]
    public function other_entities_and_other_products_are_left_alone(): void
    {
        $changed = self::product();
        $unchanged = self::product();
        $unchangedKey = CachedProductReader::cacheKey($unchanged->id());
        $this->cache->set($unchangedKey, ['name' => 'Unchanged'], 300);

        $this->invalidator->postUpdate(new PostUpdateEventArgs($changed, $this->entityManager));
        $this->invalidator->postUpdate(new PostUpdateEventArgs($changed->category(), $this->entityManager));
        $this->invalidator->postFlush(new PostFlushEventArgs($this->entityManager));

        self::assertSame(['name' => 'Unchanged'], $this->cache->get($unchangedKey));
    }

    #[Test]
    public function a_later_flush_does_not_delete_the_product_again(): void
    {
        $product = self::product();
        $key = CachedProductReader::cacheKey($product->id());
        $this->invalidator->postUpdate(new PostUpdateEventArgs($product, $this->entityManager));
        $this->invalidator->postFlush(new PostFlushEventArgs($this->entityManager));

        // Cached again by a read after the first flush; a flush that
        // changed nothing must keep it.
        $this->cache->set($key, ['name' => 'New name'], 300);
        $this->invalidator->postFlush(new PostFlushEventArgs($this->entityManager));

        self::assertSame(['name' => 'New name'], $this->cache->get($key));
    }

    private static function product(): Product
    {
        return new Product(
            ProductId::generate(),
            Sku::fromString('TSH-BLK-M'),
            'Black T-shirt, size M',
            new Money(1999, 'EUR'),
            new Category(CategoryId::generate(), 'Clothing'),
        );
    }
}
