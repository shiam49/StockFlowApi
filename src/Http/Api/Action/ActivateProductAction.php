<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Product\ActivateProduct;
use Makamay\StockFlow\Http\Api\Request\ProductIdFromPath;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\ProductResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * POST /v1/products/{id}/activate: brings back a product as active
 */
final readonly class ActivateProductAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private ActivateProduct $activateProduct,
    ) {}

    /**
     * @param array<string, string> $args route placeholders, here "id"
     */
    public function __invoke(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $product = $this->activateProduct->handle(ProductIdFromPath::read($request, $args));

        return $this->json->write($response, ProductResponse::fromProduct($product));
    }
}
