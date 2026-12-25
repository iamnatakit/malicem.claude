<?php

namespace App\Repository;

use App\Entity\Deal;
use App\Enum\DealStage;
use App\Pagination\Page;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Deal> */
class DealRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Deal::class);
    }

    /** @return Page<Deal> */
    public function search(string $query, int $page, ?DealStage $stage = null): Page
    {
        $qb = $this->createQueryBuilder('d')
            ->leftJoin('d.company', 'co')->addSelect('co')
            ->leftJoin('d.contact', 'ct')->addSelect('ct')
            ->orderBy('d.id', 'DESC');

        if ('' !== $query) {
            $qb->andWhere("LOWER(d.title) LIKE LOWER(:q) ESCAPE '!' OR LOWER(co.name) LIKE LOWER(:q) ESCAPE '!'")
                ->setParameter('q', '%'.strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']).'%');
        }

        if ($stage) {
            $qb->andWhere('d.stage = :stage')->setParameter('stage', $stage);
        }

        return Page::fromQuery($qb->getQuery(), $page);
    }

    /** @return array<string, array{count: int, total: string}> every stage, keyed by its value */
    public function summarizeByStage(): array
    {
        $summary = [];
        foreach (DealStage::cases() as $stage) {
            $summary[$stage->value] = ['count' => 0, 'total' => '0'];
        }

        $rows = $this->createQueryBuilder('d')
            ->select('d.stage AS stage, COUNT(d.id) AS dealCount, SUM(d.amount) AS total')
            ->groupBy('d.stage')
            ->getQuery()
            ->getArrayResult();

        foreach ($rows as $row) {
            $summary[$row['stage']->value] = ['count' => (int) $row['dealCount'], 'total' => (string) $row['total']];
        }

        return $summary;
    }

    /** @return list<Deal> open deals with the earliest expected close date first; overdue ones included */
    public function findClosingSoonest(int $limit): array
    {
        return $this->createQueryBuilder('d')
            ->leftJoin('d.company', 'co')->addSelect('co')
            ->where('d.stage IN (:open)')
            ->andWhere('d.expectedCloseDate IS NOT NULL')
            ->setParameter('open', DealStage::open())
            ->orderBy('d.expectedCloseDate')->addOrderBy('d.id')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
