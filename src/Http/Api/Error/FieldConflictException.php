<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Error;

use Makamay\StockFlow\Application\Exception\ConflictException;

/**
 * A conflict the client can fix, such as requesting more stock than available.
 * Returns HTTP 409 with field-level errors, using the same format as 422.
 */
final class FieldConflictException extends ConflictException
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
     * @param string $message the problem's "detail"
     */
    public static function withErrors(array $errors, string $message): self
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
