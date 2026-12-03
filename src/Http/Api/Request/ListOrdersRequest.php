<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Request;

use InvalidArgumentException;
use Makamay\StockFlow\Application\Order\OrderFilter;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Order\OrderId;
use Makamay\StockFlow\Domain\Order\OrderStatus;
use Makamay\StockFlow\Http\Api\Pagination\Cursor;
use Makamay\StockFlow\Http\Api\Validation\ValidationErrors;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;

/**
 * The validated query parameters of GET /v1/orders:
 *
 *     ?customerId=<uuid>&status=placed&limit=1..100&cursor=<nextCursor>
 *
 * All filters are optional. Missing filters are ignored.
 * Limit defaults to 20. Use the previous page's nextCursor with the
 * same filters to get the next page. Unknown parameters are ignored.
 */
final readonly class ListOrdersRequest
{
    public const int DEFAULT_LIMIT = 20;

    public const int MAX_LIMIT = 100;

    /**
     * @param positive-int $limit
     */
    private function __construct(
        public OrderFilter $filter,
        public int $limit,
        public ?OrderId $before,
    ) {}

    /**
     * @param array<mixed> $query the query parameters ($request->getQueryParams())
     *
     * @throws ValidationException
     */
    public static function fromQueryParams(array $query): self
    {
        $errors = new ValidationErrors();

        $customerId = $errors->optionalString($query['customerId'] ?? null, 'customerId');
        if ($customerId !== null) {
            $errors->check('customerId', static fn() => CustomerId::fromString($customerId));
        }

        $statusText = $errors->optionalString($query['status'] ?? null, 'status');
        $status = $statusText === null ? null : OrderStatus::tryFrom($statusText);
        if ($statusText !== null && $status === null) {
            $errors->add('status', sprintf(
                '"%s" is not a valid status. Use one of: %s.',
                $statusText,
                implode(', ', array_map(static fn(OrderStatus $case): string => $case->value, OrderStatus::cases())),
            ));
        }

        $limit = $errors->optionalIntegerText($query['limit'] ?? null, 'limit', 1, self::MAX_LIMIT);

        $before = null;
        $cursor = $errors->optionalString($query['cursor'] ?? null, 'cursor');
        if ($cursor !== null) {
            try {
                $before = OrderId::fromString(Cursor::decode($cursor));
            } catch (InvalidArgumentException) {
                // One message for every bad token: its content is not the client's business.
                $errors->add('cursor', 'This cursor is invalid.');
            }
        }

        $errors->throwIfAny('The query parameters are invalid.');

        return new self(
            new OrderFilter($customerId === null ? null : CustomerId::fromString($customerId), $status),
            max(1, $limit ?? self::DEFAULT_LIMIT),
            $before,
        );
    }
}
