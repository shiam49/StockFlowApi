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
        string $message,
    ) {
        parent::__construct($message);
    }

    /**
     * @param array<string, list<string>> $errors messages per field
     * @param string $message the problem's "detail", saying which part of the request is invalid
     */
    public static function withErrors(array $errors, string $message = 'The request body is invalid.'): self
    {
        return new self($errors, $message);
    }

    /**
     * @return array<string, list<string>>
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
