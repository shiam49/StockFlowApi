<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Category;

use InvalidArgumentException;

/**
 * A product category entity.
 *
 * Plain PHP: the Doctrine mapping lives in
 * src/Infrastructure/Doctrine/Mapping/Makamay.StockFlow.Domain.Category.Category.dcm.xml.
 */
final class Category
{
    public const int NAME_MAX_LENGTH = 100;

    // Stored as a string so Doctrine can map it with its built-in "guid"
    // type; id() returns it as a CategoryId.
    private readonly string $id;

    private readonly string $name;

    /**
     * @throws InvalidArgumentException when the name is empty or too long
     */
    public function __construct(CategoryId $id, string $name)
    {
        $name = trim($name);

        if ($name === '') {
            throw new InvalidArgumentException('The category name must not be empty.');
        }

        if (mb_strlen($name) > self::NAME_MAX_LENGTH) {
            throw new InvalidArgumentException(sprintf(
                'The category name must not be longer than %d characters.',
                self::NAME_MAX_LENGTH,
            ));
        }

        $this->id = $id->value;
        $this->name = $name;
    }

    public function id(): CategoryId
    {
        return CategoryId::fromString($this->id);
    }

    public function name(): string
    {
        return $this->name;
    }
}
