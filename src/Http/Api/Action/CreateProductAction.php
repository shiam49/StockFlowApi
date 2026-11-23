<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Category\CategoryNotFoundException;
use Makamay\StockFlow\Application\Product\CreateProduct;
use Makamay\StockFlow\Http\Api\Request\CreateProductRequest;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\ProductResponse;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * POST /v1/products. Body: see CreateProductRequest.
 *
 * 201 with the new product. Errors are thrown and turned into problem
 * details by HttpErrorHandler: 422 for an invalid body or an unknown
 * category, 409 when the SKU is already taken.
 */
final readonly class CreateProductAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private CreateProduct $createProduct,
    ) {}

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $input = CreateProductRequest::fromParsedBody($request->getParsedBody());

        try {
            $product = $this->createProduct->handle($input->sku, $input->name, $input->price, $input->categoryId);
        } catch (CategoryNotFoundException) {
            throw ValidationException::withErrors(['categoryId' => ['This category does not exist.']]);
        }

        return $this->json->write($response, ProductResponse::fromProduct($product), 201)
            ->withHeader('Location', '/v1/products/' . $product->id()->value);
    }
}
