<?php

declare(strict_types=1);

namespace Xver\MiCartera\Domain\Stock\Infrastructure\Doctrine;

use Doctrine\Persistence\ManagerRegistry;
use Xver\MiCartera\Domain\Currency\Domain\Currency;
use Xver\MiCartera\Domain\Entity\Infrastructure\Doctrine\EntityRepository;
use Xver\MiCartera\Domain\Stock\Domain\Stock;
use Xver\MiCartera\Domain\Stock\Domain\StockCollection;
use Xver\MiCartera\Domain\Stock\Domain\StockRepositoryInterface;
use Xver\PhpAppCoreBundle\Entity\Domain\EntityNotFoundException;

/**
 * @template-extends EntityRepository<Stock>
 *
 * @psalm-api
 */
class StockRepository extends EntityRepository implements StockRepositoryInterface
{
    public function __construct(ManagerRegistry $managerRegistry)
    {
        parent::__construct($managerRegistry, Stock::class);
    }

    #[\Override]
    public function findById(string $code): ?Stock
    {
        return $this->findOneBy(['code' => $code]);
    }

    #[\Override]
    public function findByIdOrThrowException(string $id): Stock
    {
        $entity = $this->findById($id);
        if (null === $entity) {
            throw new EntityNotFoundException('Stock', $id);
        }

        return $entity;
    }

    #[\Override]
    public function findByCurrency(
        Currency $currency,
        ?int $limit = null,
        int $offset = 0,
        string $sortField = 'code',
        string $sortDir = 'ASC',
        string $code = '',
        string $name = ''
    ): StockCollection {
        $query = $this->createQueryBuilder('stock')
            ->andWhere('stock.currency = :currency')
            ->setParameter('currency', $currency->getIso3())
            ->orderBy('stock.' . $sortField, $sortDir);

        if ('' !== $code) {
            $query->andWhere('LOWER(stock.code) LIKE LOWER(:code)')->setParameter('code', '%' . $code . '%');
        }
        if ('' !== $name) {
            $query->andWhere('LOWER(stock.name) LIKE LOWER(:name)')->setParameter('name', '%' . $name . '%');
        }
        if (null !== $limit) {
            $query->setMaxResults($limit)->setFirstResult($offset);
        }

        /** @var list<Stock> $stocks */
        $stocks = $query->getQuery()->getResult();

        return new StockCollection($stocks);
    }

    #[\Override]
    public function countByCurrency(
        Currency $currency,
        string $code = '',
        string $name = ''
    ): int {
        $query = $this->createQueryBuilder('stock')
            ->select('COUNT(stock.code)')
            ->andWhere('stock.currency = :currency')
            ->setParameter('currency', $currency->getIso3());
        if ('' !== $code) {
            $query->andWhere('LOWER(stock.code) LIKE LOWER(:code)')->setParameter('code', '%' . $code . '%');
        }
        if ('' !== $name) {
            $query->andWhere('LOWER(stock.name) LIKE LOWER(:name)')->setParameter('name', '%' . $name . '%');
        }

        return (int) $query->getQuery()->getSingleScalarResult();
    }
}
