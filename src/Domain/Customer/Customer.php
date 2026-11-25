<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\Customer;

use InvalidArgumentException;

/**
 * Someone who places orders. Two customers can't have same email address.
 *
 * Plain PHP: the Doctrine mapping lives in
 * src/Infrastructure/Doctrine/Mapping/Makamay.StockFlow.Domain.Customer.Customer.dcm.xml.
 */
final class Customer
{
    public const int NAME_MAX_LENGTH = 200;

    // ID and email are stored as strings so Doctrine can map them with
    // built-in types; id() and email() return them as value objects.
    private readonly string $id;

    private readonly string $name;

    private readonly string $email;

    /**
     * @throws InvalidArgumentException when the name is empty or too long
     */
    public function __construct(CustomerId $id, string $name, Email $email)
    {
        $name = trim($name);

        if ($name === '') {
            throw new InvalidArgumentException('The customer name must not be empty.');
        }

        if (mb_strlen($name) > self::NAME_MAX_LENGTH) {
            throw new InvalidArgumentException(sprintf(
                'The customer name must not be longer than %d characters.',
                self::NAME_MAX_LENGTH,
            ));
        }

        $this->id = $id->value;
        $this->name = $name;
        $this->email = $email->value;
    }

    public function id(): CustomerId
    {
        return CustomerId::fromString($this->id);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function email(): Email
    {
        return Email::fromString($this->email);
    }
}
