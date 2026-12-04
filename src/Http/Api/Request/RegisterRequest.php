<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Request;

use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\User\Password;
use Makamay\StockFlow\Http\Api\Validation\ValidationErrors;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;

/**
 * The validated body of POST /v1/register:
 *
 *     {"name": Max Mustermann", "email": "max@example.com", "password": "Secret123"}
 */
final readonly class RegisterRequest
{
    private function __construct(
        public string $name,
        public Email $email,
        public Password $password,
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

        $name = $errors->requiredString($body['name'] ?? null, 'name', Customer::NAME_MAX_LENGTH);

        $email = $errors->requiredString($body['email'] ?? null, 'email', Email::MAX_LENGTH);
        $errors->check('email', static fn() => Email::fromString($email));

        // Not read with requiredString(): a password is used exactly as
        // typed, spaces included.
        $password = $body['password'] ?? null;

        if ($password === null) {
            $errors->add('password', 'This field is required.');
        } elseif (!is_string($password)) {
            $errors->add('password', 'This field must be a string.');
        } else {
            $errors->check('password', static fn() => Password::fromString($password));
        }

        $errors->throwIfAny();

        // Only a valid string gets past throwIfAny().
        $password = is_string($password) ? $password : '';

        return new self($name, Email::fromString($email), Password::fromString($password));
    }
}
