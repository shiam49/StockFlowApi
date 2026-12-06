<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Database;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\User\RefreshToken;
use Makamay\StockFlow\Domain\User\RefreshTokenId;
use Makamay\StockFlow\Domain\User\User;
use Makamay\StockFlow\Domain\User\UserId;
use Makamay\StockFlow\Infrastructure\Doctrine\RefreshTokenRepository;
use PHPUnit\Framework\Attributes\Test;

final class RefreshTokenRepositoryTest extends DatabaseTestCase
{
    private RefreshTokenRepository $repository;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new RefreshTokenRepository($this->entityManager);

        $customer = new Customer(CustomerId::generate(), 'Ada Lovelace', Email::fromString('ada@example.com'));
        $this->user = User::forCustomer(UserId::generate(), $customer, 'hash');
        $this->entityManager->persist($customer);
        $this->entityManager->persist($this->user);
    }

    #[Test]
    public function a_saved_token_is_found_by_its_hash(): void
    {
        $token = $this->token('first');
        $this->repository->save($token);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $loaded = $this->repository->findByHash(hash('sha256', 'first'));

        self::assertInstanceOf(RefreshToken::class, $loaded);
        self::assertNotSame($token, $loaded);
        self::assertSame($token->id()->value, $loaded->id()->value);
        self::assertSame($this->user->id()->value, $loaded->user()->id()->value);
        self::assertSame($token->familyId()->value, $loaded->familyId()->value);
        self::assertSame($token->expiresAt()->format('Y-m-d H:i:s'), $loaded->expiresAt()->format('Y-m-d H:i:s'));
        self::assertFalse($loaded->isRevoked());

        self::assertNull($this->repository->findByHash(hash('sha256', 'other')));
    }

    #[Test]
    public function find_by_hash_for_update_returns_an_already_loaded_token_unchanged(): void
    {
        $token = $this->token('first');
        $this->repository->save($token);
        $this->entityManager->flush();

        self::assertSame($token, $this->repository->findByHashForUpdate(hash('sha256', 'first')));
        self::assertNull($this->repository->findByHashForUpdate(hash('sha256', 'other')));
    }

    #[Test]
    public function a_revoked_token_is_saved_with_the_time(): void
    {
        $token = $this->token('first');
        $this->repository->save($token);
        $this->entityManager->flush();

        $token->revoke(new DateTimeImmutable('2026-12-05 10:00:00', new DateTimeZone('UTC')));
        $this->entityManager->flush();

        self::assertSame(
            '2026-12-05 10:00:00',
            $this->entityManager->getConnection()->fetchOne('SELECT revoked_at FROM refresh_tokens WHERE id = ?', [$token->id()->value]),
        );
    }

    #[Test]
    public function find_unrevoked_in_family_skips_revoked_tokens_and_other_families(): void
    {
        $first = $this->token('first');
        $second = $this->token('second', $first->familyId());
        $third = $this->token('third', $first->familyId());
        $otherFamily = $this->token('other');
        foreach ([$first, $second, $third, $otherFamily] as $token) {
            $this->repository->save($token);
        }
        $first->revoke(new DateTimeImmutable());
        $this->entityManager->flush();
        $this->entityManager->clear();

        $found = array_map(
            static fn(RefreshToken $token): string => $token->id()->value,
            $this->repository->findUnrevokedInFamily($first->familyId()),
        );
        sort($found);
        $expected = [$second->id()->value, $third->id()->value];
        sort($expected);

        self::assertSame($expected, $found);
    }

    #[Test]
    public function the_database_rejects_a_second_token_with_the_same_hash(): void
    {
        $this->repository->save($this->token('same'));
        $this->repository->save($this->token('same'));

        $this->expectException(UniqueConstraintViolationException::class);

        $this->entityManager->flush();
    }

    private function token(string $plainToken, ?RefreshTokenId $familyId = null): RefreshToken
    {
        $id = RefreshTokenId::generate();

        return new RefreshToken($id, $this->user, $familyId ?? $id, hash('sha256', $plainToken), new DateTimeImmutable('+1 day'));
    }
}
