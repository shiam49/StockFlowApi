<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Validation;

/**
 * Collects validation errors per field while a request DTO reads the body,
 * so the client gets all problems in one response instead of one at a time.
 *
 * The read methods return a placeholder value when a field is invalid;
 * call throwIfAny() before using the values.
 */
final class ValidationErrors
{
    /** @var array<string, list<string>> */
    private array $errors = [];

    public function add(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    /**
     * Reads a required text field and trims it.
     *
     * @param array<mixed> $body the decoded JSON body
     *
     * @return string the trimmed value, or '' when the field is invalid
     */
    public function requiredString(array $body, string $field, int $maxLength): string
    {
        $value = $body[$field] ?? null;

        if ($value === null) {
            $this->add($field, 'This field is required.');

            return '';
        }

        if (!is_string($value)) {
            $this->add($field, 'This field must be a string.');

            return '';
        }

        $value = trim($value);

        if ($value === '') {
            $this->add($field, 'This field must not be empty.');
        } elseif (mb_strlen($value) > $maxLength) {
            $this->add($field, sprintf('This field must not be longer than %d characters.', $maxLength));
        }

        return $value;
    }

    /**
     * @throws ValidationException when any error was collected
     */
    public function throwIfAny(): void
    {
        if ($this->errors !== []) {
            throw ValidationException::withErrors($this->errors);
        }
    }
}
