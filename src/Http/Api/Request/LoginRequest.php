<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Request;

use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Http\Api\Validation\ValidationErrors;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;
use SensitiveParameter;

/**
 * The validated body of POST /v1/login:
 *
 *     {"email": "ada@example.com", "password": "Secret123"}
 *
 * The password rules are not checked here: they apply to new passwords,
 * and a wrong password is simply a failed login (401).
 */
final readonly class LoginRequest
{
    private function __construct(
        public Email $email,
        #[SensitiveParameter]
        public string $password,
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

        $email = $errors->requiredString($body['email'] ?? null, 'email', Email::MAX_LENGTH);
        $errors->check('email', static fn() => Email::fromString($email));

        // Not read with requiredString(): a password is used exactly as typed.
        $password = $body['password'] ?? null;

        if ($password === null) {
            $errors->add('password', 'This field is required.');
        } elseif (!is_string($password)) {
            $errors->add('password', 'This field must be a string.');
        } elseif ($password === '') {
            $errors->add('password', 'This field must not be empty.');
        }

        $errors->throwIfAny();

        // Only a valid string gets past throwIfAny().
        $password = is_string($password) ? $password : '';

        return new self(Email::fromString($email), $password);
    }
}
