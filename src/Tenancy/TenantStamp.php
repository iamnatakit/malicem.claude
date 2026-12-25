<?php

namespace App\Tenancy;

use Symfony\Component\Messenger\Stamp\StampInterface;

/** Remembers which tenant a queued message was dispatched for. */
final readonly class TenantStamp implements StampInterface
{
    public function __construct(public int $tenantId)
    {
    }
}
