<?php

namespace App\Tenancy;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/** Takes the tenant from the signed-in user, never from the URL or submitted data. */
final readonly class TenantRequestListener
{
    public function __construct(private Security $security, private TenantContext $context)
    {
    }

    // The firewall runs at priority 8, so the user is known by now; controllers have not run yet.
    #[AsEventListener(priority: 7)]
    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $user = $this->security->getUser();
        $this->context->switchTo($user instanceof User ? $user->getTenant()->getId() : null);
    }
}
