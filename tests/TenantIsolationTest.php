<?php

namespace App\Tests;

use App\Entity\Company;
use App\Entity\Contact;
use App\Entity\Deal;
use App\Entity\Tenant;
use App\Entity\User;
use App\Enum\DealStage;
use App\Security\TenantVoter;
use App\Tenancy\TenantOwned;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;

/** The signed-in user belongs to tenant A; tenant B owns one record of each kind. */
final class TenantIsolationTest extends CrmTestCase
{
    private Tenant $other;
    private User $otherUser;
    private Company $otherCompany;
    private Contact $otherContact;
    private Deal $otherDeal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->save((new Company())->setName('Own company'));

        $this->other = new Tenant('Tenant B');
        $this->otherUser = new User('bob@example.com', $this->other);
        $this->otherUser->setPassword('unused');
        $this->save($this->other, $this->otherUser);

        $this->actInTenant($this->other);
        $this->otherCompany = (new Company())->setName('Secret company');
        $this->otherContact = (new Contact())->setFirstName('Secret')->setLastName('Person')->setCompany($this->otherCompany);
        $this->otherDeal = (new Deal())->setTitle('Secret deal')->setAmount('777')->setCompany($this->otherCompany)
            ->setExpectedCloseDate(new \DateTimeImmutable('2027-01-31'));
        $this->save($this->otherCompany, $this->otherContact, $this->otherDeal);
        $this->em->clear();

        $this->actInTenant($this->tenant);
        $this->client->loginUser($this->user);
    }

    public function testPagesNeverShowOtherTenantsRecords(): void
    {
        foreach (['/', '/companies', '/companies?q=secret', '/contacts', '/deals', '/contacts/new', '/deals/new'] as $path) {
            $this->client->request('GET', $path);
            self::assertResponseIsSuccessful($path);
            self::assertStringNotContainsString('Secret', $this->client->getResponse()->getContent(), $path);
            self::assertStringNotContainsString('777', $this->client->getResponse()->getContent(), $path);
        }

        $this->client->request('GET', '/companies');
        self::assertSelectorTextContains('tbody', 'Own company');
        self::assertSelectorTextContains('.account', 'Tenant A');
    }

    public function testEachTenantSeesItsOwnRecordsOnTheSameServer(): void
    {
        $this->client->request('GET', '/companies');
        self::assertSelectorTextSame('tbody a', 'Own company');

        $this->client->loginUser($this->otherUser);
        $this->client->request('GET', '/companies');
        self::assertSelectorCount(1, 'tbody a');
        self::assertSelectorTextSame('tbody a', 'Secret company');
    }

    #[DataProvider('recordActions')]
    public function testOtherTenantsRecordsAnswerNotFound(string $method, string $type, string $suffix): void
    {
        $id = ['companies' => $this->otherCompany, 'contacts' => $this->otherContact, 'deals' => $this->otherDeal][$type]->getId();

        $this->client->request($method, "/$type/$id$suffix", ['stage' => 'won']);

        self::assertResponseStatusCodeSame(404);
        $this->actInTenant($this->other);
        $this->em->clear();
        self::assertSame(DealStage::Lead, $this->em->find(Deal::class, $this->otherDeal->getId())->getStage());
    }

    public static function recordActions(): iterable
    {
        foreach (['companies', 'contacts', 'deals'] as $type) {
            yield "$type show" => ['GET', $type, ''];
            yield "$type edit" => ['GET', $type, '/edit'];
            yield "$type save" => ['POST', $type, '/edit'];
            yield "$type delete" => ['POST', $type, '/delete'];
        }
        yield 'deals stage' => ['POST', 'deals', '/stage'];
    }

    public function testFormRejectsForgedReferenceToOtherTenant(): void
    {
        $companyId = $this->otherCompany->getId();

        // Prefilling from the URL ignores the foreign company...
        $crawler = $this->client->request('GET', '/contacts/new?company='.$companyId);
        self::assertSelectorNotExists('#contact_company option[selected][value="'.$companyId.'"]');

        // ...and so does submitting its ID directly.
        $form = $crawler->selectButton('บันทึก')->form(['contact[firstName]' => 'Eve', 'contact[lastName]' => 'Mallory']);
        $values = $form->getPhpValues();
        $values['contact']['company'] = (string) $companyId;
        $this->client->request('POST', '/contacts/new', $values);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('#contact_company_error', 'ตัวเลือกที่เลือกไม่ถูกต้อง');
    }

    public function testNewRecordBelongsToTheUsersTenant(): void
    {
        $this->client->request('GET', '/companies/new');
        $this->client->submitForm('บันทึก', ['company[name]' => 'Fresh']);

        $company = $this->em->getRepository(Company::class)->findOneBy(['name' => 'Fresh']);
        self::assertSame($this->tenant->getId(), $company->getTenant()->getId());
    }

    public function testWithoutTenantNothingCanBeReadOrWritten(): void
    {
        $this->actInTenant(null);

        self::assertSame(0, $this->em->getRepository(Company::class)->count());
        self::assertNull($this->em->find(Company::class, $this->otherCompany->getId()));

        $this->expectExceptionMessage('No current tenant');
        $this->save((new Company())->setName('Orphan'));
    }

    public function testCodeCannotModifyAnotherTenantsRecord(): void
    {
        $this->actInTenant($this->other);
        $company = $this->em->find(Company::class, $this->otherCompany->getId());
        $this->actInTenant($this->tenant);

        $company->setName('Changed');

        $this->expectExceptionMessage('belongs to another tenant');
        $this->em->flush();
    }

    public function testCodeCannotLinkToAnotherTenantsRecord(): void
    {
        $this->actInTenant($this->other);
        $company = $this->em->find(Company::class, $this->otherCompany->getId());
        $this->actInTenant($this->tenant);

        $this->expectExceptionMessage('belongs to another tenant');
        $this->save((new Contact())->setFirstName('Eve')->setLastName('Mallory')->setCompany($company));
    }

    public function testVoterDeniesOtherTenant(): void
    {
        $decisions = static::getContainer()->get(AccessDecisionManagerInterface::class);

        foreach ([TenantVoter::VIEW, TenantVoter::EDIT, TenantVoter::DELETE] as $attribute) {
            $own = new UsernamePasswordToken($this->otherUser, 'main', $this->otherUser->getRoles());
            $foreign = new UsernamePasswordToken($this->user, 'main', $this->user->getRoles());
            self::assertTrue($decisions->decide($own, [$attribute], $this->otherDeal));
            self::assertFalse($decisions->decide($foreign, [$attribute], $this->otherDeal));
        }
    }

    public function testEveryEntityIsTenantOwnedOrListedHere(): void
    {
        $shared = [Tenant::class, User::class];

        foreach ($this->em->getMetadataFactory()->getAllMetadata() as $metadata) {
            if (!\in_array($metadata->getName(), $shared, true)) {
                self::assertTrue(is_a($metadata->getName(), TenantOwned::class, true), $metadata->getName().' must implement TenantOwned');
            }
        }
    }
}
