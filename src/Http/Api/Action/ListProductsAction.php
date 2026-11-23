<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Product\ProductRepositoryInterface;
use Makamay\StockFlow\Http\Api\Pagination\Cursor;
use Makamay\StockFlow\Http\Api\Request\ListProductsRequest;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\ProductResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * GET /v1/products?categoryId=<uuid>&active=true|false&limit=20&cursor=<token>
 *
 * 200 with {"data": [...], "nextCursor": "<token>" | null}: one page of
 * matching products, oldest first, each in the ProductResponse shape.
 * nextCursor is null on the last page. 422 for invalid parameters.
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

        // One product more than the page size tells whether a next page
        // exists, without a COUNT query.
        $products = $this->products->search($input->filter, $input->limit + 1, $input->after);
        $page = array_slice($products, 0, $input->limit);

        $nextCursor = null;
        if (count($products) > $input->limit) {
            $nextCursor = Cursor::encode($products[$input->limit - 1]->id()->value);
        }

        return $this->json->write($response, [
            'data' => array_map(ProductResponse::fromProduct(...), $page),
            'nextCursor' => $nextCursor,
        ]);
    }
}
