<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Request;

use Makamay\StockFlow\Domain\Order\Order;
use Makamay\StockFlow\Http\Api\Validation\ValidationErrors;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;

/**
 * The validated body of POST /v1/orders/{id}/cancel. The body is optional:
 *
 *     {"reason": "The customer changed their mind."}
 *
 * Without a body (or without "reason", or with null) there is no reason.
 */
final readonly class CancelOrderRequest
{
    private function __construct(
        public ?string $reason,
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

        $reason = null;
        if (($body['reason'] ?? null) !== null) {
            $reason = $errors->requiredString($body['reason'], 'reason', Order::CANCEL_REASON_MAX_LENGTH);
        }

        $errors->throwIfAny();

        return new self($reason);
    }
}
