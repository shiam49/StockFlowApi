<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Pagination;

use InvalidArgumentException;

final class Cursor
{
    public static function encode(string $position): string
    {
        return rtrim(strtr(base64_encode($position), '+/', '-_'), '=');
    }

    /**
     * @throws InvalidArgumentException when $cursor is not a token made by encode()
     */
    public static function decode(string $cursor): string
    {
        $position = base64_decode(strtr($cursor, '-_', '+/'), true);

        if ($position === false || $position === '' || self::encode($position) !== $cursor) {
            throw new InvalidArgumentException('This cursor is invalid.');
        }

        return $position;
    }
}
