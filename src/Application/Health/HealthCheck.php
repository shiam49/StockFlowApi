<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\Health;

/**
 * One check run by GET /v1/health, e.g. "can we reach the database?".
 * Infrastructure implements it; the HTTP layer only knows this interface.
 */
interface HealthCheck
{
    public function isHealthy(): bool;
}
