<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application;

use Makamay\StockFlow\Application\Transaction\TransactionManager;

final readonly class InMemoryTransactionManager implements TransactionManager
{
    public function transactional(callable $operation): mixed
    {
        return $operation();
    }
}
