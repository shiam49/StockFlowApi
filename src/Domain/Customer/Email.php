<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Customer;

use InvalidArgumentException;

/**
 * An email address, trimmed and stored in lowercase so that
 * "Ada@Example.com" and "ada@example.com" count as the same address.
 */
final readonly class Email
{
    public const int MAX_LENGTH = 254;

    private function __construct(
        public string $value,
    ) {}

    /**
     * @throws InvalidArgumentException when $value is not a valid email address
     */
    public static function fromString(string $value): self
    {
        $email = mb_strtolower(trim($value));

        if (mb_strlen($email) > self::MAX_LENGTH || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException(sprintf('"%s" is not a valid email address.', trim($value)));
        }

        return new self($email);
    }
}
