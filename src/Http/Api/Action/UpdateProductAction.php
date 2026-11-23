<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Category\CategoryNotFoundException;
use Makamay\StockFlow\Application\Product\UpdateProduct;
use Makamay\StockFlow\Http\Api\Request\ProductIdFromPath;
use Makamay\StockFlow\Http\Api\Request\UpdateProductRequest;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Http\Api\Response\ProductResponse;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * PATCH /v1/products/{id}. Body: see UpdateProductRequest.
 *
 * 200 with the updated product. Errors are thrown and turned into problem
 * details by HttpErrorHandler: 404 for an unknown product, 422 for an
 * invalid body or an unknown category.
 */
final readonly class UpdateProductAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private UpdateProduct $updateProduct,
    ) {}

    /**
     * @param array<string, string> $args route placeholders, here "id"
     */
    public function __invoke(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        // The URL is checked first: an unknown product is a 404 whatever the body says.
        $id = ProductIdFromPath::read($request, $args);
        $input = UpdateProductRequest::fromParsedBody($request->getParsedBody());

        try {
            $product = $this->updateProduct->handle($id, $input->name, $input->price, $input->categoryId);
        } catch (CategoryNotFoundException) {
            // Like on create: the category ID is a value in the body, so 422.
            throw ValidationException::withErrors(['categoryId' => ['This category does not exist.']]);
        }

        return $this->json->write($response, ProductResponse::fromProduct($product));
    }
}
