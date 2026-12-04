<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Makamay\StockFlow\Application\User\UserRepositoryInterface;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\User\User;

final readonly class UserRepository implements UserRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function save(User $user): void
    {
        $this->entityManager->persist($user);
    }

    public function findByEmail(Email $email): ?User
    {
        return $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email->value]);
    }

    public function existsWithEmail(Email $email): bool
    {
        // Email values are always lowercase, so a plain comparison is enough.
        return $this->entityManager->getRepository(User::class)->count(['email' => $email->value]) > 0;
    }
}
