<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use InvalidArgumentException;
use Makamay\StockFlow\Application\Product\ProductNotFoundException;
use Makamay\StockFlow\Application\Product\ProductRepositoryInterface;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\ProductResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpNotFoundException;

/**
 * GET /v1/products/{id}: 200 with the product (same shape as POST returns).
 *
 * 404 when no product has that ID, including IDs that are not UUIDs:
 * no product can have such an ID, so the client gets the same answer.
 */
final readonly class GetProductAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private ProductRepositoryInterface $products,
    ) {}

    /**
     * @param array<string, string> $args route placeholders, here "id"
     *
     * @throws HttpNotFoundException when the ID is not a UUID
     * @throws ProductNotFoundException when no product has the ID
     */
    public function __invoke(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $id = $args['id'] ?? '';

        try {
            $productId = ProductId::fromString($id);
        } catch (InvalidArgumentException) {
            throw new HttpNotFoundException($request, sprintf('Product "%s" was not found.', $id));
        }

        $product = $this->products->get($productId);

        return $this->json->write($response, ProductResponse::fromProduct($product));
    }
}
