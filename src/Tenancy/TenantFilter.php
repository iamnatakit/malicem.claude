<?php

namespace App\Tenancy;

use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;

/**
 * Limits every ORM query on tenant-owned records to the current tenant.
 *
 * It is always on and matches nothing until TenantContext names a tenant.
 * Raw SQL bypasses it, so raw queries must filter by tenant_id themselves. So does find() when
 * the record is already in memory; use findOneBy() in code that switches tenants.
 */
final class TenantFilter extends SQLFilter
{
    public const NAME = 'tenant';
    public const PARAMETER = 'tenant_id';

    public function addFilterConstraint(ClassMetadata $targetEntity, string $targetTableAlias): string
    {
        if (!$targetEntity->getReflectionClass()->implementsInterface(TenantOwned::class)) {
            return '';
        }

        if (!$this->hasParameter(self::PARAMETER)) {
            return '1 = 0';
        }

        return sprintf('%s.tenant_id = %s', $targetTableAlias, $this->getParameter(self::PARAMETER));
    }
}
