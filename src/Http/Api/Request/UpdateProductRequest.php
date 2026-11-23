<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Request;

use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Shared\Money;
use Makamay\StockFlow\Http\Api\Validation\ValidationErrors;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;

/**
 * The validated body of PATCH /v1/products/{id}, for example
 * {"price": {"amount": 1499, "currency": "EUR"}}.
 *
 * Only the fields sent are changed, with the same rules as on create; a
 * property is null here when its field was not sent. null as a value is
 * rejected (none of the fields can be empty), the SKU can't be changed,
 * and at least one field must be sent.
 */
final readonly class UpdateProductRequest
{
    private const array CHANGEABLE_FIELDS = ['name', 'price', 'categoryId'];

    private function __construct(
        public ?string $name,
        public ?Money $price,
        public ?CategoryId $categoryId,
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

        if (array_key_exists('sku', $body)) {
            $errors->add('sku', "This field can't be changed.");
        }

        $sent = array_values(array_filter(
            self::CHANGEABLE_FIELDS,
            static fn(string $field): bool => array_key_exists($field, $body),
        ));

        if ($sent === []) {
            $errors->add('body', 'Send at least one of: ' . implode(', ', self::CHANGEABLE_FIELDS) . '.');
        }

        foreach ($sent as $field) {
            if ($body[$field] === null) {
                $errors->add($field, 'This field must not be null.');
            }
        }

        $name = isset($body['name'])
            ? $errors->requiredString($body['name'], 'name', Product::NAME_MAX_LENGTH)
            : null;

        $price = isset($body['price'])
            ? $errors->requiredMoney($body['price'], 'price')
            : null;

        $categoryId = isset($body['categoryId'])
            ? $errors->requiredString($body['categoryId'], 'categoryId', 36)
            : null;
        if ($categoryId !== null) {
            $errors->check('categoryId', static fn() => CategoryId::fromString($categoryId));
        }

        $errors->throwIfAny();

        return new self(
            $name,
            $price,
            $categoryId === null ? null : CategoryId::fromString($categoryId),
        );
    }
}
