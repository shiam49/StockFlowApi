<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Action;

use Makamay\StockFlow\Application\Category\CreateCategory;
use Makamay\StockFlow\Http\Api\Request\CreateCategoryRequest;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * POST /v1/categories with {"name": "..."}.
 *
 * 201 with the new category. Errors are thrown and turned into problem
 * details by HttpErrorHandler: 422 for an invalid body, 409 when the name
 * is already taken.
 */
final readonly class CreateCategoryAction
{
    public function __construct(
        private JsonResponseWriter $json,
        private CreateCategory $createCategory,
    ) {}

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $input = CreateCategoryRequest::fromParsedBody($request->getParsedBody());

        $category = $this->createCategory->handle($input->name);

        return $this->json->write($response, [
            'id' => $category->id()->value,
            'name' => $category->name(),
        ], 201);
    }
}
