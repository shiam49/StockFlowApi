<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Product\DeactivateProduct;
use Makamay\StockFlow\Http\Api\Request\ProductIdFromPath;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * DELETE /v1/products/{id}: a soft delete. 204 No Content.
 *
 * The product is deactivated, not removed: stock and orders keep referring
 * to it, GET /v1/products/{id} still returns it with "active": false, and
 * POST /v1/products/{id}/activate brings it back. Repeating the request
 * gives 204 again. 404 for an unknown product.
 */
final readonly class DeleteProductAction
{
    public function __construct(
        private DeactivateProduct $deactivateProduct,
    ) {}

    /**
     * @param array<string, string> $args route placeholders, here "id"
     */
    public function __invoke(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $this->deactivateProduct->handle(ProductIdFromPath::read($request, $args));

        return $response->withStatus(204);
    }
}
