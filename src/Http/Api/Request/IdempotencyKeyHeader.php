<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Request;

use InvalidArgumentException;
use Makamay\StockFlow\Application\Order\IdempotencyKey;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Reads the optional Idempotency-Key header. A client sends a unique value
 * (e.g. a UUID) per intended order and the same value again on every retry.
 */
final class IdempotencyKeyHeader
{
    public const string NAME = 'Idempotency-Key';

    /**
     * @return string|null the key, or null when the header was not sent
     *
     * @throws ValidationException when the header is sent but is not a valid key (422)
     */
    public static function read(ServerRequestInterface $request): ?string
    {
        if (!$request->hasHeader(self::NAME)) {
            return null;
        }

        $key = $request->getHeaderLine(self::NAME);

        try {
            IdempotencyKey::validate($key);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withErrors([self::NAME => [$exception->getMessage()]], 'The request headers are invalid.');
        }

        return $key;
    }
}
