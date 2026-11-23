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
 */
final readonly class CreateProductRequest
{
    // The price_amount column is INT UNSIGNED.
    public const int MAX_PRICE_AMOUNT = 4_294_967_295;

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

        $price = $errors->requiredObject($body['price'] ?? null, 'price');
        $amount = 0;
        $currency = '';

        // Without a price object, its fields would only repeat the same problem.
        if (!$errors->has('price')) {
            $amount = $errors->requiredInteger($price['amount'] ?? null, 'price.amount', 0, self::MAX_PRICE_AMOUNT);
            $currency = $errors->requiredString($price['currency'] ?? null, 'price.currency', 3);
            $errors->check('price.currency', static fn() => new Money(0, $currency));
        }

        $categoryId = $errors->requiredString($body['categoryId'] ?? null, 'categoryId', 36);
        $errors->check('categoryId', static fn() => CategoryId::fromString($categoryId));

        $errors->throwIfAny();

        return new self(
            Sku::fromString($sku),
            $name,
            new Money($amount, $currency),
            CategoryId::fromString($categoryId),
        );
    }
}
