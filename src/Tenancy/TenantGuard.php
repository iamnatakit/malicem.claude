<?php

namespace App\Tenancy;

use App\Entity\Tenant;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Events;

/** Stamps new records with the current tenant and refuses any write that crosses tenants. */
#[AsDoctrineListener(Events::prePersist)]
#[AsDoctrineListener(Events::onFlush)]
final readonly class TenantGuard
{
    public function __construct(private TenantContext $context)
    {
    }

    public function prePersist(PrePersistEventArgs $args): void
    {
        $entity = $args->getObject();

        if ($entity instanceof TenantOwned && null === $entity->getTenant()) {
            $entity->assignTenant($args->getObjectManager()->getReference(Tenant::class, $this->requireTenantId()));
        }
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        $em = $args->getObjectManager();
        $uow = $em->getUnitOfWork();

        foreach ([$uow->getScheduledEntityInsertions(), $uow->getScheduledEntityUpdates(), $uow->getScheduledEntityDeletions()] as $entities) {
            foreach ($entities as $entity) {
                if ($entity instanceof TenantOwned) {
                    $this->check($entity);
                    $this->checkReferences($entity, $em);
                }
            }
        }
    }

    private function checkReferences(TenantOwned $entity, EntityManagerInterface $em): void
    {
        $metadata = $em->getClassMetadata($entity::class);

        foreach ($metadata->getAssociationNames() as $name) {
            if (!$metadata->isSingleValuedAssociation($name)) {
                continue;
            }

            $related = $metadata->getFieldValue($entity, $name);
            if ($related instanceof TenantOwned) {
                $this->check($related);
            }
        }
    }

    private function check(TenantOwned $entity): void
    {
        if ($entity->getTenant()?->getId() !== $this->requireTenantId()) {
            throw new \LogicException(sprintf('Refused to write %s: it belongs to another tenant.', $entity::class));
        }
    }

    private function requireTenantId(): int
    {
        return $this->context->getTenantId()
            ?? throw new \LogicException('No current tenant. Call TenantContext::switchTo() first.');
    }
}
