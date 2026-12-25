<?php

namespace App\Tests;

use App\Entity\Company;
use App\Entity\Contact;
use App\Entity\Deal;
use App\Enum\DealStage;

final class CrmTest extends CrmTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->client->loginUser($this->user);
    }

    public function testCreateCompanyThenContactThenDeal(): void
    {
        $this->client->request('GET', '/companies/new');
        $this->client->submitForm('บันทึก', ['company[name]' => 'Acme', 'company[website]' => 'acme.example.com']);
        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Acme');
        self::assertSelectorExists('a[href="https://acme.example.com"]');

        // "เพิ่มผู้ติดต่อ" preselects the company, and "เพิ่มดีล" on the contact preselects both.
        $this->client->clickLink('เพิ่มผู้ติดต่อ');
        $this->client->submitForm('บันทึก', ['contact[firstName]' => 'Grace', 'contact[lastName]' => 'Hopper']);
        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Grace Hopper');

        $this->client->clickLink('เพิ่มดีล');
        $this->client->submitForm('บันทึก', ['deal[title]' => 'Big order', 'deal[amount]' => '1234.50', ...$this->dateFields(31, 1, 2027)]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.details', '฿1,234.50');
        self::assertSelectorTextContains('.details', '31 ม.ค. 2570');

        $deal = $this->em->getRepository(Deal::class)->findOneBy(['title' => 'Big order']);
        self::assertSame('Acme', $deal->getCompany()->getName());
        self::assertSame('Grace Hopper', $deal->getContact()->getFullName());
    }

    public function testInvalidInputIsReportedAndNotSaved(): void
    {
        $this->client->request('GET', '/companies/new');
        $this->client->submitForm('บันทึก', ['company[name]' => '', 'company[website]' => 'javascript:alert(1)']);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorCount(2, '[aria-invalid]');
        self::assertSelectorTextContains('#company_name_error', 'กรุณากรอกข้อมูลช่องนี้');
        self::assertSelectorTextContains('#company_website_error', 'รูปแบบเว็บไซต์ไม่ถูกต้อง');

        $this->client->request('GET', '/deals/new');
        $this->client->submitForm('บันทึก', ['deal[title]' => 'Bad', 'deal[amount]' => '-5']);
        self::assertResponseStatusCodeSame(422);

        $this->client->request('GET', '/deals/new');
        $this->client->submitForm('บันทึก', ['deal[title]' => 'Bad', 'deal[amount]' => 'abc', ...$this->dateFields(31, 2, 2027)]);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('#deal_amount_error', 'กรุณากรอกเป็นตัวเลข');
        self::assertSelectorTextContains('#deal_expectedCloseDate_error', 'กรุณากรอกวันที่ให้ถูกต้อง');

        $this->client->request('GET', '/deals/new');
        $this->client->submitForm('บันทึก', ['deal[title]' => 'Bad', 'deal[amount]' => '']);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('#deal_amount_error', 'กรุณากรอกข้อมูลช่องนี้');

        self::assertSame(0, $this->em->getRepository(Company::class)->count());
        self::assertSame(0, $this->em->getRepository(Deal::class)->count());
    }

    public function testDateFieldShowsBuddhistYearsAndKeepsOldDates(): void
    {
        $deal = $this->deal('Old deal', '10')->setExpectedCloseDate(new \DateTimeImmutable('2001-04-13'));
        $this->save($deal);

        $this->client->request('GET', '/deals/'.$deal->getId().'/edit');
        self::assertSelectorTextSame('#deal_expectedCloseDate_month option[selected]', 'เมษายน');
        self::assertSelectorTextSame('#deal_expectedCloseDate_year option[selected]', '2544');
        $this->client->submitForm('บันทึก');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.details', '13 เม.ย. 2544');

        // Choosing no day, month and year clears the date; choosing only some is an error.
        $this->client->clickLink('แก้ไข');
        $this->client->submitForm('บันทึก', ['deal[expectedCloseDate][day]' => '']);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('#deal_expectedCloseDate_error', 'กรุณากรอกวันที่ให้ถูกต้อง');
        $this->client->submitForm('บันทึก', $this->dateFields('', '', ''));
        self::assertResponseRedirects();

        $this->em->clear();
        self::assertNull($this->em->find(Deal::class, $deal->getId())->getExpectedCloseDate());
    }

    public function testEditContact(): void
    {
        $contact = $this->contact('Grace', 'Hoper');
        $this->save($contact);

        $this->client->request('GET', '/contacts/'.$contact->getId().'/edit');
        $this->client->submitForm('บันทึก', ['contact[lastName]' => 'Hopper']);
        $this->client->followRedirect();

        self::assertSelectorTextContains('h1', 'Grace Hopper');
    }

    public function testSearchTreatsWildcardsLiterally(): void
    {
        $this->save($this->company('Acme'), $this->company('100% Wool'), $this->contact('Grace', 'Hopper'));

        $this->client->request('GET', '/companies?q=ACM');
        self::assertSelectorCount(1, 'tbody a');
        $this->client->request('GET', '/companies?q=%25');
        self::assertSelectorCount(1, 'tbody a');
        self::assertSelectorTextContains('tbody', '100% Wool');
        $this->client->request('GET', '/contacts?q=grace+hop');
        self::assertSelectorCount(1, 'tbody a');
        $this->client->request('GET', '/deals?q=nothing');
        self::assertSelectorTextContains('tbody', 'ไม่พบดีลตามเงื่อนไขนี้');
    }

    public function testListsArePaginated(): void
    {
        $this->save(...array_map(fn (int $i) => $this->company(sprintf('Company %02d', $i)), range(1, 30)));

        $this->client->request('GET', '/companies?q=company');
        self::assertSelectorCount(25, 'tbody tr');
        $this->client->clickLink('ถัดไป');
        self::assertSelectorCount(5, 'tbody tr');
        self::assertSelectorTextContains('.pagination', 'หน้า 2 จาก 2');

        $this->client->request('GET', '/companies?page=999');
        self::assertSelectorCount(5, 'tbody tr');
    }

    public function testMovingDealUpdatesDashboardAndStageFilter(): void
    {
        $deal = $this->deal('Big order', '1000.25');
        $this->save($deal, $this->deal('Small order', '99.50'));

        $this->client->request('GET', '/');
        self::assertSelectorTextContains('.stats', '฿1,099.75');

        $this->client->request('GET', '/deals/'.$deal->getId());
        $this->client->submitForm('ย้าย', ['stage' => 'won']);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.details', 'ปิดการขายได้');

        $this->client->request('GET', '/');
        self::assertSelectorTextContains('.stats > div:nth-child(1)', '฿99.50');
        self::assertSelectorTextContains('.stats > div:nth-child(2)', '฿1,000.25');
        // The won deal is no longer in "ใกล้ปิดที่สุด".
        self::assertSelectorTextNotContains('main', 'Big order');

        $this->client->request('GET', '/deals?stage=won');
        self::assertSelectorCount(1, 'tbody a');
    }

    public function testDeletingCompanyKeepsItsContactsAndDeals(): void
    {
        $company = $this->company('Acme');
        $contact = $this->contact('Grace', 'Hopper')->setCompany($company);
        $deal = $this->deal('Big order', '10')->setCompany($company)->setContact($contact);
        $this->save($company, $contact, $deal);
        $this->em->clear();

        $this->client->request('GET', '/companies/'.$company->getId());
        $this->client->submitForm('ลบ');
        self::assertResponseRedirects('/companies');

        $this->em->clear();
        self::assertSame(0, $this->em->getRepository(Company::class)->count());
        self::assertNull($this->em->find(Contact::class, $contact->getId())->getCompany());
        self::assertNull($this->em->find(Deal::class, $deal->getId())->getCompany());
        self::assertNotNull($this->em->find(Deal::class, $deal->getId())->getContact());
    }

    public function testStateChangesNeedCsrfToken(): void
    {
        $deal = $this->deal('Big order', '10');
        $this->save($deal);

        $this->client->request('POST', '/deals/'.$deal->getId().'/delete');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('POST', '/deals/'.$deal->getId().'/stage', ['stage' => 'won']);
        self::assertResponseStatusCodeSame(403);

        $this->em->clear();
        self::assertSame(DealStage::Lead, $this->em->find(Deal::class, $deal->getId())->getStage());
    }

    private function dateFields(int|string $day, int|string $month, int|string $year): array
    {
        return ['deal[expectedCloseDate][day]' => $day, 'deal[expectedCloseDate][month]' => $month, 'deal[expectedCloseDate][year]' => $year];
    }

    private function company(string $name): Company
    {
        return (new Company())->setName($name);
    }

    private function contact(string $firstName, string $lastName): Contact
    {
        return (new Contact())->setFirstName($firstName)->setLastName($lastName);
    }

    private function deal(string $title, string $amount): Deal
    {
        return (new Deal())->setTitle($title)->setAmount($amount)->setExpectedCloseDate(new \DateTimeImmutable('2027-01-31'));
    }
}
