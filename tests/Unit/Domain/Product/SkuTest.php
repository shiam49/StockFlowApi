<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Domain\Product;

use InvalidArgumentException;
use Makamay\StockFlow\Domain\Product\Sku;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SkuTest extends TestCase
{
    #[Test]
    #[DataProvider('validSkus')]
    public function it_accepts_a_valid_sku_and_stores_it_trimmed_in_uppercase(string $value, string $expected): void
    {
        self::assertSame($expected, Sku::fromString($value)->value);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function validSkus(): iterable
    {
        yield 'uppercase' => ['TSH-BLK-M', 'TSH-BLK-M'];
        yield 'lowercase with spaces' => [' tsh-blk-m ', 'TSH-BLK-M'];
        yield 'digits only' => ['123', '123'];
        yield 'shortest' => ['AB1', 'AB1'];
        yield 'longest' => [str_repeat('A', Sku::MAX_LENGTH), str_repeat('A', Sku::MAX_LENGTH)];
    }

    #[Test]
    #[DataProvider('invalidSkus')]
    public function it_rejects_an_invalid_sku(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);

        Sku::fromString($value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidSkus(): iterable
    {
        yield 'empty' => [''];
        yield 'too short' => ['AB'];
        yield 'too long' => [str_repeat('A', Sku::MAX_LENGTH + 1)];
        yield 'starts with a hyphen' => ['-ABC'];
        yield 'underscore' => ['AB_12'];
        yield 'space inside' => ['AB 12'];
        yield 'non-ASCII letter' => ['ÄBC'];
    }
}
