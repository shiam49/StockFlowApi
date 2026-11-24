<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Product\ProductNotFoundException;
use Makamay\StockFlow\Application\Product\ProductReaderInterface;
use Makamay\StockFlow\Http\Api\Request\ProductIdFromPath;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\ProductResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpNotFoundException;

/**
 * GET /v1/products/{id}: 200 with the product (same shape as POST returns).
 *
 * 404 when no product has that ID, including IDs that are not UUIDs
 * (see ProductIdFromPath).
 *
 * Reads through ProductReaderInterface, which the container wires to the
 * cached reader (CachedProductReader), so repeated reads skip MySQL.
 */
final readonly class GetProductAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private ProductReaderInterface $products,
    ) {}

    /**
     * @param array<string, string> $args route placeholders, here "id"
     *
     * @throws HttpNotFoundException when the ID is not a UUID
     * @throws ProductNotFoundException when no product has the ID
     */
    public function __invoke(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $product = $this->products->get(ProductIdFromPath::read($request, $args));

        return $this->json->write($response, ProductResponse::fromView($product));
    }
}
