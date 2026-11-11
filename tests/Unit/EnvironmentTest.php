<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Checks that tests run on the PHP version and required extensions.
 */
final class EnvironmentTest extends TestCase
{
    #[Test]
    public function it_runs_on_php_8_4_or_newer(): void
    {
        self::assertGreaterThanOrEqual(80400, PHP_VERSION_ID);
    }

    #[Test]
    #[DataProvider('requiredExtensions')]
    public function required_extension_is_loaded(string $extension): void
    {
        self::assertTrue(extension_loaded($extension), "PHP extension '{$extension}' is not loaded.");
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function requiredExtensions(): iterable
    {
        yield 'pdo_mysql' => ['pdo_mysql'];
        yield 'intl' => ['intl'];
    }
}
