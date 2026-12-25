<?php

namespace App\Tenancy;

use App\Entity\Tenant;

/**
 * A record that belongs to one tenant. Every entity holding customer data must implement this,
 * normally through TenantOwnedTrait: TenantFilter and TenantGuard then protect it automatically.
 */
interface TenantOwned
{
    public function getTenant(): ?Tenant;

    /** Called by TenantGuard when the record is first saved. */
    public function assignTenant(Tenant $tenant): void;
}
