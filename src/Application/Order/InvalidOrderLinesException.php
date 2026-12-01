<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use RuntimeException;

/**
 * Contains all problems found when adding products to an order.
 * A product may not be added because it does not exist, is inactive,
 * or uses a different currency.
 *
 * All problems are reported at once, with the position of each affected
 * line in the request (0 = first line). The messages can be shown directly
 * to the customer.
 */
final class InvalidOrderLinesException extends RuntimeException
{
    /**
     * @param array<int, string> $problems message per line position
     */
    private function __construct(
        private readonly array $problems,
    ) {
        parent::__construct('Some order lines are invalid.');
    }

    /**
     * @param array<int, string> $problems message per line position
     */
    public static function withProblems(array $problems): self
    {
        return new self($problems);
    }

    /**
     * @return array<int, string> message per line position
     */
    public function problems(): array
    {
        return $this->problems;
    }
}
