<?php

namespace App\Repository;

use App\Entity\OutgoingEmail;
use App\Pagination\Page;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<OutgoingEmail> */
class OutgoingEmailRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OutgoingEmail::class);
    }

    /** @return Page<OutgoingEmail> */
    public function search(string $query, int $page): Page
    {
        $qb = $this->createQueryBuilder('e')->orderBy('e.id', 'DESC');

        if ('' !== $query) {
            $qb->andWhere("LOWER(e.subject) LIKE LOWER(:q) ESCAPE '!' OR LOWER(e.recipient) LIKE LOWER(:q) ESCAPE '!'")
                ->setParameter('q', '%'.strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']).'%');
        }

        return Page::fromQuery($qb->getQuery(), $page);
    }
}
