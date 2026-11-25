<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Response;

use Makamay\StockFlow\Domain\Customer\Customer;

/**
 * The JSON shape of a customer in API responses.
 */
final class CustomerResponse
{
    /**
     * @return array{id: string, name: string, email: string}
     */
    public static function fromCustomer(Customer $customer): array
    {
        return [
            'id' => $customer->id()->value,
            'name' => $customer->name(),
            'email' => $customer->email()->value,
        ];
    }
}
