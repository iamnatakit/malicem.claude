<?php

namespace App\Tests;

use App\Entity\Tenant;
use App\Entity\User;
use App\Tenancy\TenantContext;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Gives every test its own empty in-memory database and one user, who belongs to $tenant. */
abstract class CrmTestCase extends WebTestCase
{
    protected const EMAIL = 'ada@example.com';
    protected const PASSWORD = 'correct horse battery';

    protected KernelBrowser $client;
    protected EntityManagerInterface $em;
    protected Tenant $tenant;
    protected User $user;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // Rebooting the kernel between requests would drop the in-memory database.
        $this->client->disableReboot();

        // Login throttling counters are kept on disk between runs.
        static::getContainer()->get('cache.rate_limiter')->clear();

        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());

        $this->tenant = new Tenant('Tenant A');
        $this->save($this->tenant);
        $this->actInTenant($this->tenant);

        $this->user = new User(self::EMAIL, $this->tenant);
        $this->user->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($this->user, self::PASSWORD));
        $this->save($this->user);
    }

    protected function actInTenant(?Tenant $tenant): void
    {
        static::getContainer()->get(TenantContext::class)->switchTo($tenant?->getId());
    }

    protected function save(object ...$entities): void
    {
        foreach ($entities as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
    }
}
