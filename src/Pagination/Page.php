<?php

namespace App\Pagination;

use Doctrine\ORM\Query;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * @template T of object
 */
final readonly class Page
{
    public const PER_PAGE = 25;

    /** @param list<T> $items */
    private function __construct(
        public array $items,
        public int $number,
        public int $total,
        public int $lastPage,
    ) {
    }

    /** A page number outside the range shows the nearest page that exists. */
    public static function fromQuery(Query $query, int $number): self
    {
        $paginator = new Paginator($query, fetchJoinCollection: false);
        $total = \count($paginator);
        $lastPage = max(1, (int) ceil($total / self::PER_PAGE));
        $number = min(max(1, $number), $lastPage);

        $query->setFirstResult(($number - 1) * self::PER_PAGE)->setMaxResults(self::PER_PAGE);

        return new self(iterator_to_array($paginator, false), $number, $total, $lastPage);
    }
}
