<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Doctrine;

use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Makamay\StockFlow\Application\Cache\CacheInterface;
use Makamay\StockFlow\Application\Product\CachedProductReader;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;

/**
 * Doctrine event listener: when a flush has written changes to products,
 * it deletes their cache entries, so the next GET /v1/products/{id} reads
 * the new data from MySQL.
 */
final class ProductCacheInvalidator
{
    /** @var array<string, ProductId> products changed since the last flush, keyed by ID */
    private array $changed = [];

    public function __construct(
        private readonly CacheInterface $cache,
    ) {}

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $entity = $args->getObject();

        if ($entity instanceof Product) {
            $this->changed[$entity->id()->value] = $entity->id();
        }
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        $changed = $this->changed;
        $this->changed = [];

        foreach ($changed as $id) {
            $this->cache->delete(CachedProductReader::cacheKey($id));
        }
    }
}
