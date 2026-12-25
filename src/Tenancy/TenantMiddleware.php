<?php

namespace App\Tenancy;

use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;

/** Carries the current tenant along with every queued message, so workers only touch that tenant's records. */
final readonly class TenantMiddleware implements MiddlewareInterface
{
    public function __construct(private TenantContext $context)
    {
    }

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $stamp = $envelope->last(TenantStamp::class);

        if (null === $envelope->last(ReceivedStamp::class)) {
            $tenantId = $this->context->getTenantId();
            if (null === $stamp && null !== $tenantId) {
                $envelope = $envelope->with(new TenantStamp($tenantId));
            }

            return $stack->next()->handle($envelope, $stack);
        }

        return $this->context->runAs($stamp?->tenantId, static fn () => $stack->next()->handle($envelope, $stack));
    }
}
