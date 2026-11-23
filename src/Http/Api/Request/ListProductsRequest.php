<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Request;

use InvalidArgumentException;
use Makamay\StockFlow\Application\Product\ProductFilter;
use Makamay\StockFlow\Domain\Category\CategoryId;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Http\Api\Pagination\Cursor;
use Makamay\StockFlow\Http\Api\Validation\ValidationErrors;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;

/**
 * The validated query parameters of GET /v1/products:
 *
 *     ?categoryId=<uuid>&active=true|false&limit=1..100&cursor=<nextCursor>
 *
 * All are optional. A missing filter means "don't filter on this"; limit
 * defaults to 20. cursor is the nextCursor of the previous page; it only
 * marks a position, so send the same filters with it. Unknown parameters
 * are ignored.
 */
final readonly class ListProductsRequest
{
    public const int DEFAULT_LIMIT = 20;

    public const int MAX_LIMIT = 100;

    /**
     * @param positive-int $limit
     */
    private function __construct(
        public ProductFilter $filter,
        public int $limit,
        public ?ProductId $after,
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

        $limit = $errors->optionalIntegerText($query['limit'] ?? null, 'limit', 1, self::MAX_LIMIT);

        $after = null;
        $cursor = $errors->optionalString($query['cursor'] ?? null, 'cursor');
        if ($cursor !== null) {
            try {
                $after = ProductId::fromString(Cursor::decode($cursor));
            } catch (InvalidArgumentException) {
                // One message for every bad token: its content is not the client's business.
                $errors->add('cursor', 'This cursor is invalid.');
            }
        }

        $errors->throwIfAny('The query parameters are invalid.');

        return new self(
            new ProductFilter($categoryId === null ? null : CategoryId::fromString($categoryId), $active),
            max(1, $limit ?? self::DEFAULT_LIMIT),
            $after,
        );
    }
}
