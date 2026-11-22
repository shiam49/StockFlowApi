<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Product;

use InvalidArgumentException;
use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Domain\Shared\Money;

/**
 *
 * Plain PHP: the Doctrine mapping lives in
 * src/Infrastructure/Doctrine/Mapping/Makamay.StockFlow.Domain.Product.Product.dcm.xml.
 */
final class Product
{
    public const int NAME_MAX_LENGTH = 200;

    // ID and SKU are stored as strings so Doctrine can map them with
    // built-in types; id() and sku() return them as value objects.
    private readonly string $id;

    private readonly string $sku;

    private readonly string $name;

    private readonly Money $price;

    private readonly Category $category;

    private readonly bool $active;

    /**
     * @throws InvalidArgumentException when the name is empty or too long
     */
    public function __construct(ProductId $id, Sku $sku, string $name, Money $price, Category $category)
    {
        $name = trim($name);

        if ($name === '') {
            throw new InvalidArgumentException('The product name must not be empty.');
        }

        if (mb_strlen($name) > self::NAME_MAX_LENGTH) {
            throw new InvalidArgumentException(sprintf(
                'The product name must not be longer than %d characters.',
                self::NAME_MAX_LENGTH,
            ));
        }

        $this->id = $id->value;
        $this->sku = $sku->value;
        $this->name = $name;
        $this->price = $price;
        $this->category = $category;
        $this->active = true;
    }

    public function id(): ProductId
    {
        return ProductId::fromString($this->id);
    }

    public function sku(): Sku
    {
        return Sku::fromString($this->sku);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function price(): Money
    {
        return $this->price;
    }

    public function category(): Category
    {
        return $this->category;
    }

    public function isActive(): bool
    {
        return $this->active;
    }
}
