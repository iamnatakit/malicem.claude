<?php

namespace App\Email;

use App\Entity\OutgoingEmail;
use App\Message\SendContactEmail;
use App\Tenancy\TenantContext;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

final readonly class ContactEmailQueue
{
    public function __construct(
        private EntityManagerInterface $em,
        private MessageBusInterface $bus,
        private RateLimiterFactoryInterface $tenantEmailLimiter,
        private TenantContext $context,
    ) {
    }

    /** @return bool false when the tenant has reached its hourly limit; nothing is saved then */
    public function add(OutgoingEmail $email): bool
    {
        if (!$this->tenantEmailLimiter->create((string) $this->context->getTenantId())->consume()->isAccepted()) {
            return false;
        }

        // One transaction, so an email is never stored without being queued.
        $this->em->wrapInTransaction(function () use ($email): void {
            $email->markQueued();
            $this->em->persist($email);
            $this->em->flush();
            $this->bus->dispatch(new SendContactEmail($email->getId()));
        });

        return true;
    }
}
