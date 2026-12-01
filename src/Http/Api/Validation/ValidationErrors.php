<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Validation;

use InvalidArgumentException;
use Makamay\StockFlow\Domain\Shared\Money;

/**
 * Collects validation errors per field while a request DTO reads the body,
 * so the client gets all problems in one response instead of one at a time.
 * Fields inside objects are named with a dot, for example "price.amount".
 *
 * The read methods take the raw value ($body['name'] ?? null) and return a
 * placeholder ('' or 0 or []) when it is invalid; call throwIfAny() before
 * using the values.
 */
final class ValidationErrors
{
    // Money amounts are stored in INT UNSIGNED columns.
    public const int MAX_MONEY_AMOUNT = 4_294_967_295;

    /** @var array<string, list<string>> */
    private array $errors = [];

    public function add(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    public function has(string $field): bool
    {
        return isset($this->errors[$field]);
    }

    /**
     * A required text value, trimmed.
     *
     * @return string the trimmed value, or '' when it is invalid
     */
    public function requiredString(mixed $value, string $field, int $maxLength): string
    {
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
     * A required whole number between $min and $max. JSON numbers with a
     * decimal point (19.99, 1999.0) are rejected.
     *
     * @return int the value, or 0 when it is invalid
     */
    public function requiredInteger(mixed $value, string $field, int $min, int $max): int
    {
        if ($value === null) {
            $this->add($field, 'This field is required.');

            return 0;
        }

        if (!is_int($value)) {
            $this->add($field, 'This field must be a whole number.');

            return 0;
        }

        if ($value < $min || $value > $max) {
            $this->add($field, sprintf('This field must be between %d and %d.', $min, $max));
        }

        return $value;
    }

    /**
     * A required JSON array (a list such as [1, 2]; an object is rejected)
     * with 1 to $maxItems items, whose items are then read one by one.
     *
     * @return list<mixed> the items, or [] when it is invalid
     */
    public function requiredList(mixed $value, string $field, int $maxItems): array
    {
        if ($value === null) {
            $this->add($field, 'This field is required.');

            return [];
        }

        if (!is_array($value) || !array_is_list($value)) {
            $this->add($field, 'This field must be a list.');

            return [];
        }

        if ($value === []) {
            $this->add($field, 'This field must not be empty.');
        } elseif (count($value) > $maxItems) {
            $this->add($field, sprintf('This field must not have more than %d items.', $maxItems));

            return [];
        }

        return $value;
    }

    /**
     * A required JSON object, whose fields are then read one by one.
     *
     * @return array<mixed> the decoded object, or [] when it is invalid
     */
    public function requiredObject(mixed $value, string $field): array
    {
        if ($value === null) {
            $this->add($field, 'This field is required.');

            return [];
        }

        if (!is_array($value)) {
            $this->add($field, 'This field must be an object.');

            return [];
        }

        return $value;
    }

    /**
     * A required amount of money: {"amount": <whole number of cents>,
     * "currency": "EUR"}. Errors are reported for the object itself or,
     * when it is an object, for "<field>.amount" and "<field>.currency".
     *
     * @return Money the value, or 0 XXX (ISO 4217's "no currency") when it is invalid
     */
    public function requiredMoney(mixed $value, string $field): Money
    {
        $placeholder = new Money(0, 'XXX');
        $money = $this->requiredObject($value, $field);

        // Without an object, its fields would only repeat the same problem.
        if ($this->has($field)) {
            return $placeholder;
        }

        $amount = $this->requiredInteger($money['amount'] ?? null, $field . '.amount', 0, self::MAX_MONEY_AMOUNT);
        $currency = $this->requiredString($money['currency'] ?? null, $field . '.currency', 3);
        $this->check($field . '.currency', static fn() => new Money(0, $currency));

        if ($this->has($field . '.amount') || $this->has($field . '.currency')) {
            return $placeholder;
        }

        return new Money($amount, $currency);
    }

    /**
     * Checks a value with a Domain value object: runs $create and records
     * its InvalidArgumentException message as the field's error. Skipped
     * when the field already has an error, so the client sees one clear
     * message instead of two for the same problem.
     *
     * @param callable(): mixed $create
     */
    public function check(string $field, callable $create): void
    {
        if ($this->has($field)) {
            return;
        }

        try {
            $create();
        } catch (InvalidArgumentException $exception) {
            $this->add($field, $exception->getMessage());
        }
    }

    /**
     * An optional text value, for example a query parameter.
     *
     * @return string|null the value as given, or null when it is missing or invalid
     */
    public function optionalString(mixed $value, string $field): ?string
    {
        if ($value === null) {
            return null;
        }

        if (!is_string($value)) {
            $this->add($field, 'This field must be a string.');

            return null;
        }

        return $value;
    }

    /**
     * An optional whole number written as text, as in query parameters
     * (?limit=50), between $min and $max.
     *
     * @return int|null the value, or null when it is missing or invalid
     */
    public function optionalIntegerText(mixed $value, string $field, int $min, int $max): ?int
    {
        $text = $this->optionalString($value, $field);

        if ($text === null) {
            return null;
        }

        if (preg_match('/^\d+$/', $text) !== 1) {
            $this->add($field, 'This field must be a whole number.');

            return null;
        }

        $number = (int) $text;

        if ($number < $min || $number > $max) {
            $this->add($field, sprintf('This field must be between %d and %d.', $min, $max));

            return null;
        }

        return $number;
    }

    /**
     * An optional yes/no value written as the text "true" or "false", as
     * in query parameters (?active=true). Other spellings are rejected.
     *
     * @return bool|null the value, or null when it is missing or invalid
     */
    public function optionalBooleanText(mixed $value, string $field): ?bool
    {
        return match ($this->optionalString($value, $field)) {
            null => null,
            'true' => true,
            'false' => false,
            default => $this->invalidBooleanText($field),
        };
    }

    /**
     * @param string $message the problem's "detail", saying which part of the request is invalid
     *
     * @throws ValidationException when any error was collected
     */
    public function throwIfAny(string $message = 'The request body is invalid.'): void
    {
        if ($this->errors !== []) {
            throw ValidationException::withErrors($this->errors, $message);
        }
    }

    private function invalidBooleanText(string $field): null
    {
        $this->add($field, 'This field must be "true" or "false".');

        return null;
    }
}
