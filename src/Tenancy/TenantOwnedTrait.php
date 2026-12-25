<?php

namespace App\Tenancy;

use App\Entity\Tenant;
use Doctrine\ORM\Mapping as ORM;

trait TenantOwnedTrait
{
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Tenant $tenant = null;

    public function getTenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function assignTenant(Tenant $tenant): void
    {
        if (null !== $this->tenant) {
            throw new \LogicException('A record cannot move to another tenant.');
        }

        $this->tenant = $tenant;
    }
}
