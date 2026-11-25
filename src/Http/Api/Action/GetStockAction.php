<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Inventory\StockItemRepositoryInterface;
use Makamay\StockFlow\Http\Api\Request\ProductIdFromPath;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\StockItemResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * GET /v1/products/{id}/stock: 200 with the product's quantities on hand,
 * reserved and available. 404 for an unknown product.
 *
 * Read-only, so it uses the repository directly (no use case class). Always
 * read from MySQL, not the cache: stock changes often and must be exact.
 */
final readonly class GetStockAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private StockItemRepositoryInterface $stockItems,
    ) {}

    /**
     * @param array<string, string> $args route placeholders, here "id"
     */
    public function __invoke(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $stockItem = $this->stockItems->get(ProductIdFromPath::read($request, $args));

        return $this->json->write($response, StockItemResponse::fromStockItem($stockItem));
    }
}
