<?php

namespace App\Message;

/** Asks a worker to send a stored email. TenantMiddleware adds the tenant. */
final readonly class SendContactEmail
{
    public function __construct(public int $emailId)
    {
    }
}
