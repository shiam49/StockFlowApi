<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Product\ProductRepositoryInterface;
use Makamay\StockFlow\Http\Api\Request\ListProductsRequest;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\ProductResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * GET /v1/products?categoryId=<uuid>&active=true|false
 *
 * 200 with {"data": [...]}: the matching products, oldest first, each in
 * the ProductResponse shape. 422 for invalid filter values.
 *
 * Reads through the repository directly, like GetProductAction.
 */
final readonly class ListProductsAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private ProductRepositoryInterface $products,
    ) {}

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $input = ListProductsRequest::fromQueryParams($request->getQueryParams());

        $products = $this->products->search($input->filter);

        return $this->json->write($response, [
            'data' => array_map(ProductResponse::fromProduct(...), $products),
        ]);
    }
}
