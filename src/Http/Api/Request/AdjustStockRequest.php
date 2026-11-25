<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Request;

use Makamay\StockFlow\Domain\Inventory\StockMovementReason;
use Makamay\StockFlow\Http\Api\Validation\ValidationErrors;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;

/**
 * This validated body of POST /v1/products/{id}/stock-movements:
 *
 *     {"quantityChange": 10, "reason": "received"}
 *
 * quantityChange is a whole number, positive to add units and negative to
 * remove them, never 0. reason is one of the StockMovementReason values.
 */
final readonly class AdjustStockRequest
{
    public const int MAX_QUANTITY_CHANGE = 1_000_000;

    private function __construct(
        public int $quantityChange,
        public StockMovementReason $reason,
    ) {}

    /**
     * @param mixed $body the parsed request body ($request->getParsedBody())
     *
     * @throws ValidationException
     */
    public static function fromParsedBody(mixed $body): self
    {
        $body = is_array($body) ? $body : [];
        $errors = new ValidationErrors();

        $quantityChange = $errors->requiredInteger(
            $body['quantityChange'] ?? null,
            'quantityChange',
            -self::MAX_QUANTITY_CHANGE,
            self::MAX_QUANTITY_CHANGE,
        );
        if (!$errors->has('quantityChange') && $quantityChange === 0) {
            $errors->add('quantityChange', 'This field must not be 0.');
        }

        $reason = $errors->requiredString($body['reason'] ?? null, 'reason', 20);
        $errors->check('reason', static fn() => StockMovementReason::fromString($reason));

        $errors->throwIfAny();

        return new self($quantityChange, StockMovementReason::fromString($reason));
    }
}
