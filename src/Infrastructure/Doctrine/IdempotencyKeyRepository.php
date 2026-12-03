<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Makamay\StockFlow\Application\Order\IdempotencyKey;
use Makamay\StockFlow\Application\Order\IdempotencyKeyRepositoryInterface;

final readonly class IdempotencyKeyRepository implements IdempotencyKeyRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function save(IdempotencyKey $idempotencyKey): void
    {
        $this->entityManager->persist($idempotencyKey);
    }

    public function find(string $key): ?IdempotencyKey
    {
        return $this->entityManager->find(IdempotencyKey::class, $key);
    }
}
