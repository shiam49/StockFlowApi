<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Domain\Category;

use Faker\Factory;
use InvalidArgumentException;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Category\CategoryId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CategoryTest extends TestCase
{
    #[Test]
    public function it_keeps_its_id_and_name(): void
    {
        $id = CategoryId::generate();
        $name = Factory::create()->company();

        $category = new Category($id, $name);

        self::assertSame($id->value, $category->id()->value);
        self::assertSame($name, $category->name());
    }

    #[Test]
    public function it_trims_the_name(): void
    {
        $category = new Category(CategoryId::generate(), "  Office supplies \n");

        self::assertSame('Office supplies', $category->name());
    }

    #[Test]
    public function it_accepts_a_name_of_the_maximum_length_counted_in_characters(): void
    {
        // 100 characters, but 200 bytes in UTF-8.
        $name = str_repeat('é', Category::NAME_MAX_LENGTH);

        self::assertSame($name, (new Category(CategoryId::generate(), $name))->name());
    }

    #[Test]
    #[DataProvider('invalidNames')]
    public function it_rejects_an_invalid_name(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Category(CategoryId::generate(), $name);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidNames(): iterable
    {
        yield 'empty' => [''];
        yield 'only spaces' => ['   '];
        yield 'too long' => [str_repeat('a', Category::NAME_MAX_LENGTH + 1)];
    }
}
