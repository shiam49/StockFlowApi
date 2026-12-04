<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Response;

use Makamay\StockFlow\Domain\User\User;

/**
 * The JSON shape of a user in API responses.
 */
final class UserResponse
{
    /**
     * @return array{id: string, email: string, role: string, customerId: string|null}
     */
    public static function fromUser(User $user): array
    {
        return [
            'id' => $user->id()->value,
            'email' => $user->email()->value,
            'role' => $user->role()->value,
            'customerId' => $user->customer()?->id()->value,
        ];
    }
}
