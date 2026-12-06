<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Request;

use Makamay\StockFlow\Http\Api\Validation\ValidationErrors;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;
use SensitiveParameter;

/**
 * The validated body of POST /v1/token/refresh and POST /v1/logout:
 *
 *     {"refreshToken": "9f2c..."}
 *
 * Only the shape is checked here; whether the token is valid is the use
 * case's job (401).
 */
final readonly class RefreshTokenRequest
{
    // Our tokens have 64 characters; the limit only stops absurd input.
    private const int MAX_LENGTH = 128;

    private function __construct(
        #[SensitiveParameter]
        public string $refreshToken,
    ) {}

    /**
     * @param mixed $body the parsed request body ($request->getParsedBody())
     *
     * @throws ValidationException
     */
    public static function fromParsedBody(mixed $body): self
    {
        // A missing body or a JSON value that is not an object has no fields.
        $body = is_array($body) ? $body : [];
        $errors = new ValidationErrors();

        $refreshToken = $errors->requiredString($body['refreshToken'] ?? null, 'refreshToken', self::MAX_LENGTH);

        $errors->throwIfAny();

        return new self($refreshToken);
    }
}
