<?php

namespace App\Email;

use App\Entity\OutgoingEmail;
use App\Enum\EmailStatus;
use App\Message\SendContactEmail;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantStamp;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;

/** Shows users that an email could not be sent once the worker has given up retrying. */
final readonly class MarkEmailFailedListener
{
    public function __construct(private ManagerRegistry $doctrine, private TenantContext $context)
    {
    }

    #[AsEventListener]
    public function onFailure(WorkerMessageFailedEvent $event): void
    {
        $message = $event->getEnvelope()->getMessage();
        if ($event->willRetry() || !$message instanceof SendContactEmail) {
            return;
        }

        $this->context->runAs($event->getEnvelope()->last(TenantStamp::class)?->tenantId, function () use ($message): void {
            $em = $this->doctrine->getManager();
            $email = $em->getRepository(OutgoingEmail::class)->findOneBy(['id' => $message->emailId]);
            if ($email && EmailStatus::Sent !== $email->getStatus()) {
                $email->markFailed();
                $em->flush();
            }
        });
    }
}
