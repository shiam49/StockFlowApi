<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Http\Api\Request;

use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Http\Api\Validation\ValidationErrors;
use Makamay\StockFlow\Http\Api\Validation\ValidationException;

/**
 * The validated body of POST /v1/customers:
 *
 *     {"name": "Makamay Mahmud", "email": "makamay@example.com"}
 */
final readonly class CreateCustomerRequest
{
    private function __construct(
        public string $name,
        public Email $email,
    ) {}

    /**
     * @param mixed $body the parsed request body ($request->getParsedBody())
     *
     * @throws ValidationException
     */
    public static function fromParsedBody(mixed $body): self
    {
        $body = is_array($body) ? $body : [];
        $errors = new ValidationErrors();

        $name = $errors->requiredString($body['name'] ?? null, 'name', Customer::NAME_MAX_LENGTH);

        $email = $errors->requiredString($body['email'] ?? null, 'email', Email::MAX_LENGTH);
        $errors->check('email', static fn() => Email::fromString($email));

        $errors->throwIfAny();

        return new self($name, Email::fromString($email));
    }
}
