<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Infrastructure\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Makamay\StockFlow\Application\Product\ProductFilter;
use Makamay\StockFlow\Application\Product\ProductNotFoundException;
use Makamay\StockFlow\Application\Product\ProductRepositoryInterface;
use Makamay\StockFlow\Domain\Product\Product;
use Makamay\StockFlow\Domain\Product\ProductId;
use Makamay\StockFlow\Domain\Product\Sku;

/**
 * save() only hands the product to Doctrine; the TransactionManager
 * flushes and commits, so one use case writes everything in one transaction.
 */
final readonly class ProductRepository implements ProductRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function save(Product $product): void
    {
        $this->entityManager->persist($product);
    }

    public function get(ProductId $id): Product
    {
        return $this->entityManager->find(Product::class, $id->value)
            ?? throw ProductNotFoundException::withId($id);
    }

    public function existsWithSku(Sku $sku): bool
    {
        return $this->entityManager->getRepository(Product::class)->count(['sku' => $sku->value]) > 0;
    }

    public function search(ProductFilter $filter, int $limit, ?ProductId $after = null): array
    {
        $query = $this->entityManager->createQueryBuilder()
            ->select('product')
            ->from(Product::class, 'product')
            ->orderBy('product.id', 'ASC')
            ->setMaxResults($limit);

        if ($filter->categoryId !== null) {
            $query->andWhere('IDENTITY(product.category) = :categoryId')
                ->setParameter('categoryId', $filter->categoryId->value);
        }

        if ($filter->active !== null) {
            $query->andWhere('product.active = :active')
                ->setParameter('active', $filter->active);
        }

        // Keyset pagination: continue after the last product of the previous
        // page. Uses the primary key index, so every page is equally fast.
        if ($after !== null) {
            $query->andWhere('product.id > :after')
                ->setParameter('after', $after->value);
        }

        /** @var list<Product> $products */
        $products = $query->getQuery()->getResult();

        return $products;
    }
}
