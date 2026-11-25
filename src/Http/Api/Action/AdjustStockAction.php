<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Inventory\AdjustStock;
use Makamay\StockFlow\Http\Api\Request\AdjustStockRequest;
use Makamay\StockFlow\Http\Api\Request\ProductIdFromPath;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\StockMovementResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * POST /v1/products/{id}/stock-movements: adds units to the product's stock
 * or removes them. Body: see AdjustStockRequest.
 */
final readonly class AdjustStockAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private AdjustStock $adjustStock,
    ) {}

    /**
     * @param array<string, string> $args route placeholders, here "id"
     */
    public function __invoke(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $productId = ProductIdFromPath::read($request, $args);
        $input = AdjustStockRequest::fromParsedBody($request->getParsedBody());

        $movement = $this->adjustStock->handle($productId, $input->quantityChange, $input->reason);

        return $this->json->write($response, StockMovementResponse::fromMovement($movement), 201);
    }
}
