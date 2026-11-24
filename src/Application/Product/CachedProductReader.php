<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Product;

use Makamay\StockFlow\Application\Cache\CacheInterface;
use Makamay\StockFlow\Domain\Product\ProductId;

/**
 * Decorator: serves products from the cache and asks the wrapped reader
 * only on a miss, then caches the result for TTL_SECONDS.
 *
 * A cached entry that ProductViewDto::fromArray() can't read (for example one
 * written before the fields changed) counts as a miss and is replaced.
 * Unknown products are not cached; the wrapped reader's
 * ProductNotFoundException passes through.
 */
final readonly class CachedProductReader implements ProductReaderInterface
{
    public const int TTL_SECONDS = 300;

    public function __construct(
        private ProductReaderInterface $reader,
        private CacheInterface $cache,
    ) {}

    public static function cacheKey(ProductId $id): string
    {
        return 'product:' . $id->value;
    }

    public function get(ProductId $id): ProductViewDto
    {
        $key = self::cacheKey($id);
        $cached = $this->cache->get($key);

        if ($cached !== null) {
            $view = ProductViewDto::fromArray($cached);

            if ($view !== null) {
                return $view;
            }
        }

        $view = $this->reader->get($id);
        $this->cache->set($key, $view->toArray(), self::TTL_SECONDS);

        return $view;
    }
}
