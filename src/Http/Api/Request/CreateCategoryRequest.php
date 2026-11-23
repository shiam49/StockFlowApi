<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Request;

use Makamay\StockFlow\Domain\Category\Category;
use Makamay\StockFlow\Http\Api\Validation\ValidationErrors;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;

/**
 * The validated body of POST /v1/categories: {"name": "Office supplies"}.
 */
final readonly class CreateCategoryRequest
{
    private function __construct(
        public string $name,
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
        $name = $errors->requiredString($body['name'] ?? null, 'name', Category::NAME_MAX_LENGTH);
        $errors->throwIfAny();

        return new self($name);
    }
}
