<?php

namespace App\Tenancy;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Knows which tenant the current work is for.
 *
 * TenantRequestListener sets it for web requests and TenantMiddleware for queued messages.
 * Commands must call switchTo() or runAs() before they can read or write tenant-owned records.
 */
final class TenantContext implements ResetInterface
{
    /** No tenant has this ID, so filtering by it matches nothing. */
    private const NO_TENANT = 0;

    private ?int $tenantId = null;

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function getTenantId(): ?int
    {
        return $this->tenantId;
    }

    public function switchTo(?int $tenantId): void
    {
        $this->tenantId = $tenantId;
        $this->em->getFilters()
            ->getFilter(TenantFilter::NAME)
            ->setParameter(TenantFilter::PARAMETER, $tenantId ?? self::NO_TENANT, Types::INTEGER);
    }

    /**
     * Runs a callback as the given tenant, then returns to the previous one.
     *
     * @template T
     *
     * @param callable(): T $callback
     *
     * @return T
     */
    public function runAs(?int $tenantId, callable $callback): mixed
    {
        $previous = $this->tenantId;
        $this->switchTo($tenantId);

        try {
            return $callback();
        } finally {
            $this->switchTo($previous);
        }
    }

    /** Stops a tenant from carrying over to the next request in long-running servers. */
    public function reset(): void
    {
        $this->switchTo(null);
    }
}
