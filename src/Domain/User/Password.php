<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\User;

use InvalidArgumentException;
use SensitiveParameter;

/**
 * A new password in plain text that follows the password rules:
 * 8 to 128 characters with at least one uppercase letter, one lowercase
 * letter and one digit (letters and digits of any language count).
 */
final readonly class Password
{
    public const int MIN_LENGTH = 8;

    public const int MAX_LENGTH = 128;

    private function __construct(
        #[SensitiveParameter]
        public string $value,
    ) {}

    /**
     * @throws InvalidArgumentException when the password breaks the rules
     */
    public static function fromString(#[SensitiveParameter] string $value): self
    {
        $length = mb_strlen($value);

        $followsRules = $length >= self::MIN_LENGTH
            && $length <= self::MAX_LENGTH
            && preg_match('/\p{Lu}/u', $value) === 1
            && preg_match('/\p{Ll}/u', $value) === 1
            && preg_match('/\p{Nd}/u', $value) === 1;

        if (!$followsRules) {
            throw new InvalidArgumentException(sprintf(
                'The password must be %d to %d characters long and contain at least one uppercase letter, one lowercase letter and one digit.',
                self::MIN_LENGTH,
                self::MAX_LENGTH,
            ));
        }

        return new self($value);
    }
}
