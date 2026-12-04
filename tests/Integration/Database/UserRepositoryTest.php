<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Database;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\User\Role;
use Makamay\StockFlow\Domain\User\User;
use Makamay\StockFlow\Domain\User\UserId;
use Makamay\StockFlow\Infrastructure\Doctrine\UserRepository;
use PHPUnit\Framework\Attributes\Test;

final class UserRepositoryTest extends DatabaseTestCase
{
    private UserRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new UserRepository($this->entityManager);
    }

    #[Test]
    public function a_saved_user_is_stored_with_its_customer_and_role(): void
    {
        $customer = $this->saveCustomer('max@example.com');
        $user = User::forCustomer(UserId::generate(), $customer, '$argon2id$some-hash');

        $this->repository->save($user);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $loaded = $this->entityManager->find(User::class, $user->id()->value);
        self::assertInstanceOf(User::class, $loaded);
        self::assertNotSame($user, $loaded);
        self::assertSame('max@example.com', $loaded->email()->value);
        self::assertSame('$argon2id$some-hash', $loaded->passwordHash());
        self::assertSame(Role::Customer, $loaded->role());
        self::assertSame($customer->id()->value, $loaded->customer()?->id()->value);
        self::assertSame($user->createdAt()->format('Y-m-d H:i:s'), $loaded->createdAt()->format('Y-m-d H:i:s'));

        self::assertSame(
            ['customer_id' => $customer->id()->value, 'role' => 'customer'],
            $this->entityManager->getConnection()->fetchAssociative('SELECT customer_id, role FROM users WHERE id = ?', [$user->id()->value]),
        );
    }

    #[Test]
    public function find_by_email_returns_the_user_or_null(): void
    {
        $user = User::forCustomer(UserId::generate(), $this->saveCustomer('max@example.com'), 'hash');
        $this->repository->save($user);
        $this->entityManager->flush();
        $this->entityManager->clear();

        self::assertSame($user->id()->value, $this->repository->findByEmail(Email::fromString('MAX@example.com'))?->id()->value);
        self::assertNull($this->repository->findByEmail(Email::fromString('grace@example.com')));
    }

    #[Test]
    public function a_changed_password_hash_is_saved(): void
    {
        $user = User::forCustomer(UserId::generate(), $this->saveCustomer('max@example.com'), 'old-hash');
        $this->repository->save($user);
        $this->entityManager->flush();

        $user->changePasswordHash('new-hash');
        $this->entityManager->flush();

        self::assertSame(
            'new-hash',
            $this->entityManager->getConnection()->fetchOne('SELECT password_hash FROM users WHERE id = ?', [$user->id()->value]),
        );
    }

    #[Test]
    public function exists_with_email_finds_only_saved_addresses(): void
    {
        $this->repository->save(User::forCustomer(UserId::generate(), $this->saveCustomer('max@example.com'), 'hash'));
        $this->entityManager->flush();

        self::assertTrue($this->repository->existsWithEmail(Email::fromString('MAX@example.com')));
        self::assertFalse($this->repository->existsWithEmail(Email::fromString('grace@example.com')));
    }

    #[Test]
    public function the_database_rejects_a_second_user_for_the_same_customer(): void
    {
        $customer = $this->saveCustomer('max@example.com');
        $this->repository->save(User::forCustomer(UserId::generate(), $customer, 'hash'));
        $this->repository->save(User::forCustomer(UserId::generate(), $customer, 'hash'));

        // Both rows break a unique index (customer_id and email); either error is a unique violation.
        $this->expectException(UniqueConstraintViolationException::class);

        $this->entityManager->flush();
    }

    #[Test]
    public function the_database_rejects_a_second_user_with_the_same_email(): void
    {
        $this->repository->save(User::forCustomer(UserId::generate(), $this->saveCustomer('max@example.com'), 'hash'));
        $this->entityManager->flush();

        // A plain insert: the only broken rule is the unique email.
        $this->expectException(UniqueConstraintViolationException::class);

        $this->entityManager->getConnection()->insert('users', [
            'id' => UserId::generate()->value,
            'customer_id' => null,
            'email' => 'max@example.com',
            'password_hash' => 'hash',
            'role' => 'admin',
            'created_at' => '2026-12-03 12:00:00',
        ]);
    }

    private function saveCustomer(string $email): Customer
    {
        $customer = new Customer(CustomerId::generate(), 'Max Mustermann', Email::fromString($email));
        $this->entityManager->persist($customer);

        return $customer;
    }
}
