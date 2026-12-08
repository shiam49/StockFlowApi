<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Request;

use Makamay\StockFlow\Application\Order\OrderLineInput;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Http\Api\Validation\ValidationErrors;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;

/**
 * The validated body of POST /v1/orders:
 *
 *     {"customerId": "<uuid>",
 *      "lines": [{"productId": "<uuid>", "quantity": 2}, ...]}
 *
 * customerId is optional here: customers may leave it out (their own is
 * used), admins must send it (CreateOrderAction checks that).
 *
 * Errors in a line are reported as "lines.<position>.<field>", e.g.
 * "lines.0.quantity" for the first line.
 */
final readonly class CreateOrderRequest
{
    public const int MAX_LINES = 100;

    public const int MAX_QUANTITY = 1000;

    /**
     * @param list<OrderLineInput> $lines
     */
    private function __construct(
        public ?CustomerId $customerId,
        public array $lines,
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

        $customerId = $errors->optionalString($body['customerId'] ?? null, 'customerId');
        if ($customerId !== null) {
            $errors->check('customerId', static fn() => CustomerId::fromString($customerId));
        }

        /** @var list<array{string, int}> $lines product ID and quantity per line */
        $lines = [];
        foreach ($errors->requiredList($body['lines'] ?? null, 'lines', self::MAX_LINES) as $position => $value) {
            $field = 'lines.' . $position;
            $line = $errors->requiredObject($value, $field);
            if ($errors->has($field)) {
                continue;
            }

            $productId = $errors->requiredString($line['productId'] ?? null, $field . '.productId', 36);
            $errors->check($field . '.productId', static fn() => ProductId::fromString($productId));
            $quantity = $errors->requiredInteger($line['quantity'] ?? null, $field . '.quantity', 1, self::MAX_QUANTITY);

            $lines[] = [$productId, $quantity];
        }

        $errors->throwIfAny();

        return new self(
            $customerId === null ? null : CustomerId::fromString($customerId),
            array_map(
                static fn(array $line): OrderLineInput => new OrderLineInput(ProductId::fromString($line[0]), $line[1]),
                $lines,
            ),
        );
    }
}
