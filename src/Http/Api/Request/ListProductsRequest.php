<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Request;

use Makamay\StockFlow\Application\Product\ProductFilter;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Http\Api\Validation\ValidationErrors;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;

/**
 * The validated query parameters of GET /v1/products:
 *
 *     ?categoryId=<uuid>&active=true|false
 *
 * Both are optional; a missing parameter means "don't filter on this".
 * Unknown parameters ignored.
 */
final readonly class ListProductsRequest
{
    private function __construct(
        public ProductFilter $filter,
    ) {}

    /**
     * @param array<mixed> $query the query parameters ($request->getQueryParams())
     *
     * @throws ValidationException
     */
    public static function fromQueryParams(array $query): self
    {
        $errors = new ValidationErrors();

        $categoryId = $errors->optionalString($query['categoryId'] ?? null, 'categoryId');
        if ($categoryId !== null) {
            $errors->check('categoryId', static fn() => CategoryId::fromString($categoryId));
        }

        $active = $errors->optionalBooleanText($query['active'] ?? null, 'active');

        $errors->throwIfAny('The query parameters are invalid.');

        return new self(new ProductFilter(
            $categoryId === null ? null : CategoryId::fromString($categoryId),
            $active,
        ));
    }
}
