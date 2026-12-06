<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Domain\User;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\Email;

/**
 * Customer users are linked to one customer and share their email.
 * Admin users have no customer
 *
 * Plain PHP: the Doctrine mapping lives in
 * src/Infrastructure/Doctrine/Mapping/Makamay.StockFlow.Domain.User.User.dcm.xml.
 */
final class User
{
    // ID and email are stored as strings so Doctrine can map them with
    // built-in types; id() and email() return them as value objects.
    private readonly string $id;

    private readonly ?Customer $customer;

    private readonly string $email;

    private string $passwordHash;

    private readonly Role $role;

    private readonly DateTimeImmutable $createdAt;

    /**
     * @throws InvalidArgumentException when the password hash is empty
     */
    private function __construct(UserId $id, Email $email, string $passwordHash, Role $role, ?Customer $customer)
    {
        if ($passwordHash === '') {
            throw new InvalidArgumentException('The password hash must not be empty.');
        }

        $this->id = $id->value;
        $this->email = $email->value;
        $this->passwordHash = $passwordHash;
        $this->role = $role;
        $this->customer = $customer;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    /**
     * A user with the customer role for this customer, with the customer's email address.
     *
     * @param string $passwordHash from PasswordHasherInterface::hash()
     *
     * @throws InvalidArgumentException when the password hash is empty
     */
    public static function forCustomer(UserId $id, Customer $customer, string $passwordHash): self
    {
        return new self($id, $customer->email(), $passwordHash, Role::Customer, $customer);
    }

    /**
     * A user with the admin role (staff), not linked to a customer.
     *
     * @param string $passwordHash from PasswordHasherInterface::hash()
     *
     * @throws InvalidArgumentException when the password hash is empty
     */
    public static function admin(UserId $id, Email $email, string $passwordHash): self
    {
        return new self($id, $email, $passwordHash, Role::Admin, null);
    }

    public function id(): UserId
    {
        return UserId::fromString($this->id);
    }

    public function email(): Email
    {
        return Email::fromString($this->email);
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }

    /**
     * Updates the password hash using the current security settings.
     *
     * @throws InvalidArgumentException if the hash is empty
     */
    public function changePasswordHash(string $passwordHash): void
    {
        if ($passwordHash === '') {
            throw new InvalidArgumentException('The password hash must not be empty.');
        }

        $this->passwordHash = $passwordHash;
    }

    public function role(): Role
    {
        return $this->role;
    }

    public function customer(): ?Customer
    {
        return $this->customer;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
