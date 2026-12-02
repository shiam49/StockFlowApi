<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Order;

use Makamay\StockFlow\Application\Exception\ConflictException;

final class InsufficientStockForOrderException extends ConflictException
{
    /**
     * @param array<int, string> $problems message per line position
     */
    private function __construct(
        private readonly array $problems,
    ) {
        parent::__construct('Not enough stock to place the order.');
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
