<?php

namespace App\Repository;

use App\Entity\Company;
use App\Pagination\Page;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Company> */
class CompanyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Company::class);
    }

    /** @return Page<Company> */
    public function search(string $query, int $page): Page
    {
        $qb = $this->createQueryBuilder('c')
            ->orderBy('c.name')->addOrderBy('c.id');

        if ('' !== $query) {
            $qb->andWhere("LOWER(c.name) LIKE LOWER(:q) ESCAPE '!' OR LOWER(c.industry) LIKE LOWER(:q) ESCAPE '!'")
                ->setParameter('q', '%'.strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']).'%');
        }

        return Page::fromQuery($qb->getQuery(), $page);
    }
}
