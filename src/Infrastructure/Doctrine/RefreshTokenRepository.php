<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Doctrine;

use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Makamay\StockFlow\Application\User\RefreshTokenRepositoryInterface;
use Makamay\StockFlow\Domain\User\RefreshToken;
use Makamay\StockFlow\Domain\User\RefreshTokenId;

final readonly class RefreshTokenRepository implements RefreshTokenRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function save(RefreshToken $refreshToken): void
    {
        $this->entityManager->persist($refreshToken);
    }

    public function findByHash(string $tokenHash): ?RefreshToken
    {
        return $this->entityManager->getRepository(RefreshToken::class)->findOneBy(['tokenHash' => $tokenHash]);
    }

    public function findByHashForUpdate(string $tokenHash): ?RefreshToken
    {
        $token = $this->entityManager->createQueryBuilder()
            ->select('token')
            ->from(RefreshToken::class, 'token')
            ->where('token.tokenHash = :tokenHash')
            ->setParameter('tokenHash', $tokenHash)
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getOneOrNullResult();

        return $token instanceof RefreshToken ? $token : null;
    }

    public function findUnrevokedInFamily(RefreshTokenId $familyId): array
    {
        // A null value becomes "revoked_at IS NULL".
        return $this->entityManager->getRepository(RefreshToken::class)->findBy([
            'familyId' => $familyId->value,
            'revokedAt' => null,
        ]);
    }
}
