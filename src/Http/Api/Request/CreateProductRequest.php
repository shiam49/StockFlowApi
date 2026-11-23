<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Request;

use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\Sku;
use Makamay\StockFlow\Domain\Shared\Money;
use Makamay\StockFlow\Http\Api\Validation\ValidationErrors;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;

/**
 * The validated body of POST /v1/products:
 *
 *     {"sku": "TSH-BLK-M", "name": "Black T-shirt, size M",
 *      "price": {"amount": 1999, "currency": "EUR"}, "categoryId": "<uuid>"}
 *
 * The price amount is in minor units (cents). The values are turned into
 * Domain value objects; their own rules (SKU format, currency code, UUID)
 * are reported as field errors.
 */
final readonly class CreateProductRequest
{
    public const int MAX_PRICE_AMOUNT = ValidationErrors::MAX_MONEY_AMOUNT;

    private function __construct(
        public Sku $sku,
        public string $name,
        public Money $price,
        public CategoryId $categoryId,
    ) {}

    /**
     * @param mixed $body the parsed request body ($request->getParsedBody())
     *
     * @throws ValidationException
     */
    public static function fromParsedBody(mixed $body): self
    {
        // A missing body or a JSON value that is not an object has no fields.
        $body = is_array($body) ? $body : [];
        $errors = new ValidationErrors();

        $sku = $errors->requiredString($body['sku'] ?? null, 'sku', Sku::MAX_LENGTH);
        $errors->check('sku', static fn() => Sku::fromString($sku));

        $name = $errors->requiredString($body['name'] ?? null, 'name', Product::NAME_MAX_LENGTH);

        $price = $errors->requiredMoney($body['price'] ?? null, 'price');

        $categoryId = $errors->requiredString($body['categoryId'] ?? null, 'categoryId', 36);
        $errors->check('categoryId', static fn() => CategoryId::fromString($categoryId));

        $errors->throwIfAny();

        return new self(
            Sku::fromString($sku),
            $name,
            $price,
            CategoryId::fromString($categoryId),
        );
    }
}
