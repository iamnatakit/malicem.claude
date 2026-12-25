<?php

namespace App\Tests;

use App\Entity\Tenant;
use App\Entity\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class SecurityTest extends CrmTestCase
{
    #[DataProvider('protectedPaths')]
    public function testAnonymousVisitorsAreSentToLogin(string $path): void
    {
        $this->client->request('GET', $path);

        self::assertResponseRedirects('http://localhost/login');
    }

    public static function protectedPaths(): iterable
    {
        foreach (['/', '/companies', '/contacts', '/deals', '/deals/new'] as $path) {
            yield $path => [$path];
        }
    }

    public function testSignInIgnoresEmailCaseAndSignOutEndsTheSession(): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('เข้าสู่ระบบ', ['_username' => 'ADA@example.com', '_password' => self::PASSWORD]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'ภาพรวม');

        $this->client->clickLink('ออกจากระบบ');
        $this->client->request('GET', '/');
        self::assertResponseRedirects('http://localhost/login');
    }

    public function testWrongPasswordIsRejected(): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('เข้าสู่ระบบ', ['_username' => self::EMAIL, '_password' => 'wrong']);
        $this->client->followRedirect();

        self::assertSelectorTextContains('[role=alert]', 'อีเมลหรือรหัสผ่านไม่ถูกต้อง');
    }

    public function testRepeatedFailuresAreThrottled(): void
    {
        for ($i = 0; $i < 6; ++$i) {
            $this->client->request('GET', '/login');
            $this->client->submitForm('เข้าสู่ระบบ', ['_username' => self::EMAIL, '_password' => 'wrong']);
        }
        $this->client->followRedirect();

        self::assertSelectorTextContains('[role=alert]', 'เข้าสู่ระบบผิดหลายครั้งเกินไป');
    }

    public function testCreateTenantAndUserCommands(): void
    {
        $application = new Application(static::$kernel);

        $tester = new CommandTester($application->find('app:tenant:create'));
        self::assertSame(1, $tester->execute(['name' => ' ']));
        self::assertSame(1, $tester->execute(['name' => 'Tenant A']), 'duplicate name');
        self::assertSame(0, $tester->execute(['name' => 'Tenant B']));
        $tenant = $this->em->getRepository(Tenant::class)->findOneBy(['name' => 'Tenant B']);

        $tester = new CommandTester($application->find('app:user:create'));
        self::assertSame(1, $tester->execute(['email' => 'new@example.com', 'tenant' => '999']), 'unknown tenant');
        self::assertStringContainsString('Tenant B', $tester->getDisplay());
        self::assertSame(1, $tester->execute(['email' => 'not-an-email', 'tenant' => $tenant->getId()]));
        self::assertSame(1, $tester->execute(['email' => self::EMAIL, 'tenant' => $tenant->getId()]), 'duplicate email');

        $tester->setInputs(['short']);
        self::assertSame(1, $tester->execute(['email' => 'new@example.com', 'tenant' => $tenant->getId()]));

        $tester->setInputs(['a long enough password']);
        self::assertSame(0, $tester->execute(['email' => 'New@Example.com', 'tenant' => $tenant->getId()]));
        self::assertSame($tenant, $this->em->getRepository(User::class)->findOneBy(['email' => 'new@example.com'])->getTenant());
    }
}
