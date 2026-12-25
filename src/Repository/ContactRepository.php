<?php

namespace App\Repository;

use App\Entity\Contact;
use App\Pagination\Page;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Contact> */
class ContactRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Contact::class);
    }

    /** @return Page<Contact> */
    public function search(string $query, int $page): Page
    {
        $qb = $this->createQueryBuilder('c')
            ->leftJoin('c.company', 'co')->addSelect('co')
            ->orderBy('c.lastName')->addOrderBy('c.firstName')->addOrderBy('c.id');

        if ('' !== $query) {
            $qb->andWhere("LOWER(CONCAT(c.firstName, CONCAT(' ', c.lastName))) LIKE LOWER(:q) ESCAPE '!' OR LOWER(c.email) LIKE LOWER(:q) ESCAPE '!' OR LOWER(co.name) LIKE LOWER(:q) ESCAPE '!'")
                ->setParameter('q', '%'.strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']).'%');
        }

        return Page::fromQuery($qb->getQuery(), $page);
    }
}
