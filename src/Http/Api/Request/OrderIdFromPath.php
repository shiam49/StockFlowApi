<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Request;

use InvalidArgumentException;
use Makamay\StockFlow\Domain\Order\OrderId;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpNotFoundException;

/**
 * Reads the order ID from routes like /v1/orders/{id}/place.
 *
 * An ID that is not a UUID gives the same 404 as an unknown one: no order
 * can have such an ID, so the client gets one answer for both.
 */
final class OrderIdFromPath
{
    /**
     * @param array<string, string> $args the route placeholders
     *
     * @throws HttpNotFoundException when the ID is not a UUID
     */
    public static function read(ServerRequestInterface $request, array $args): OrderId
    {
        $id = $args['id'] ?? '';

        try {
            return OrderId::fromString($id);
        } catch (InvalidArgumentException) {
            throw new HttpNotFoundException($request, sprintf('Order "%s" was not found.', $id));
        }
    }
}
