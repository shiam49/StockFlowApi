<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\User;

/**
 * What a user is allowed to do. Stored as its string value.
 */
enum Role: string
{
    case Customer = 'customer';

    // Staff. Created with: php bin/console users:create-admin <email>
    case Admin = 'admin';
}
