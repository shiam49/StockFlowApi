<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\Cache;

use Faker\Factory;
use Makamay\StockFlow\Application\Cache\CacheInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The behaviour every CacheInterface implementation must have. A test class per
 * implementation extends this one and only says how to create the cache.
 */
abstract class CacheContractTestCase extends TestCase
{
    abstract protected function createCache(): CacheInterface;

    #[Test]
    public function get_returns_null_for_a_key_that_was_never_set(): void
    {
        self::assertNull($this->createCache()->get(self::key()));
    }

    #[Test]
    public function get_returns_the_value_that_was_set(): void
    {
        $faker = Factory::create();
        $cache = $this->createCache();
        $key = self::key();
        $value = [
            'id' => $faker->uuid(),
            'name' => $faker->sentence(3),
            'price' => ['amount' => $faker->numberBetween(0, 100_000), 'currency' => $faker->currencyCode()],
            'active' => $faker->boolean(),
            'description' => null,
            'tags' => [$faker->word(), $faker->word()],
        ];

        $cache->set($key, $value, 60);

        self::assertSame($value, $cache->get($key));
    }

    #[Test]
    public function an_empty_array_is_stored_as_a_hit_not_a_miss(): void
    {
        $cache = $this->createCache();
        $key = self::key();

        $cache->set($key, [], 60);

        self::assertSame([], $cache->get($key));
    }

    #[Test]
    public function set_replaces_the_previous_value(): void
    {
        $cache = $this->createCache();
        $key = self::key();

        $cache->set($key, ['version' => 1], 60);
        $cache->set($key, ['version' => 2], 60);

        self::assertSame(['version' => 2], $cache->get($key));
    }

    #[Test]
    public function delete_removes_only_that_key(): void
    {
        $cache = $this->createCache();
        $deleted = self::key();
        $kept = self::key();
        $cache->set($deleted, ['value' => 'deleted'], 60);
        $cache->set($kept, ['value' => 'kept'], 60);

        $cache->delete($deleted);

        self::assertNull($cache->get($deleted));
        self::assertSame(['value' => 'kept'], $cache->get($kept));
    }

    #[Test]
    public function deleting_a_missing_key_does_nothing(): void
    {
        $cache = $this->createCache();
        $key = self::key();

        $cache->delete($key);

        self::assertNull($cache->get($key));
    }

    /**
     * A new key per test, so implementations backed by a shared server
     * don't see values from other tests.
     */
    private static function key(): string
    {
        return 'test:' . Factory::create()->uuid();
    }
}
