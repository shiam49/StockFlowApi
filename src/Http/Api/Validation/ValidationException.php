<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Validation;

use RuntimeException;

/**
 * The request body failed validation. HttpErrorHandler answers with
 * 422 and the errors per field.
 */
final class ValidationException extends RuntimeException
{
    /**
     * @param array<string, list<string>> $errors messages per field
     */
    private function __construct(
        private readonly array $errors,
    ) {
        parent::__construct('The request body is invalid.');
    }

    /**
     * @param array<string, list<string>> $errors messages per field
     */
    public static function withErrors(array $errors): self
    {
        return new self($errors);
    }

    /**
     * @return array<string, list<string>>
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
