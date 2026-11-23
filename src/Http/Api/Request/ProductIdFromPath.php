<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Request;

use InvalidArgumentException;
use Makamay\StockFlow\Domain\Product\ProductId;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpNotFoundException;

/**
 * Reads the product ID from routes like /v1/products/{id}.
 *
 * An ID that is not a UUID gives the same 404 as an unknown one: no product
 * can have such an ID, so the client gets one answer for both.
 */
final class ProductIdFromPath
{
    /**
     * @param array<string, string> $args the route placeholders
     *
     * @throws HttpNotFoundException when the ID is not a UUID
     */
    public static function read(ServerRequestInterface $request, array $args): ProductId
    {
        $id = $args['id'] ?? '';

        try {
            return ProductId::fromString($id);
        } catch (InvalidArgumentException) {
            throw new HttpNotFoundException($request, sprintf('Product "%s" was not found.', $id));
        }
    }
}
