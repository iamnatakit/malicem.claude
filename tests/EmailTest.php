<?php

namespace App\Tests;

use App\Entity\Contact;
use App\Entity\OutgoingEmail;
use App\Entity\Tenant;
use App\Entity\User;
use App\Enum\EmailStatus;
use App\Message\SendContactEmail;
use App\Tenancy\TenantContext;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Mailer\Event\MessageEvent;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Messenger\MessageBusInterface;

final class EmailTest extends CrmTestCase
{
    private Contact $contact;
    private bool $serviceIsDown = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->contact = (new Contact())->setFirstName('Grace')->setLastName('Hopper')->setEmail('grace@example.com');
        $this->save($this->contact);
        $this->client->loginUser($this->user);

        static::getContainer()->get('event_dispatcher')->addListener(MessageEvent::class, function (): void {
            if ($this->serviceIsDown) {
                throw new TransportException('Service is down');
            }
        }, 1000);
    }

    public function testUserSendsEmailThroughTheQueue(): void
    {
        $this->client->request('GET', '/contacts/'.$this->contact->getId());
        $this->client->clickLink('ส่งอีเมล');
        $this->client->submitForm('ส่ง', ['outgoing_email[subject]' => 'ใบเสนอราคา', 'outgoing_email[body]' => "สวัสดี\n<b>Grace</b> & co"]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.details', 'รอส่ง');
        self::assertEmailCount(0);

        $this->runWorker();

        self::assertEmailCount(1);
        $message = self::getMailerMessage();
        self::assertEmailAddressContains($message, 'To', 'grace@example.com');
        self::assertEmailAddressContains($message, 'Reply-To', self::EMAIL);
        self::assertSame('Tenant A', $message->getFrom()[0]->getName());
        self::assertEmailSubjectContains($message, 'ใบเสนอราคา');
        self::assertEmailTextBodyContains($message, '<b>Grace</b> & co');
        self::assertEmailHtmlBodyContains($message, '&lt;b&gt;Grace&lt;/b&gt; &amp; co');
        self::assertSame(EmailStatus::Sent, $this->onlyEmail()->getStatus());

        $this->client->request('GET', '/emails?q=GRACE@');
        self::assertSelectorTextContains('tbody', 'ส่งแล้ว');
        $thaiTime = $this->onlyEmail()->getCreatedAt()->setTimezone(new \DateTimeZone('Asia/Bangkok'))->format('H:i');
        self::assertSelectorTextContains('tbody', $thaiTime);
    }

    public function testFailedEmailIsRetriedThenMarkedAndCanBeResent(): void
    {
        $this->serviceIsDown = true;
        $this->send();
        $this->runWorker();
        self::assertSame(EmailStatus::Queued, $this->onlyEmail()->getStatus(), 'a retry is still due');
        $this->runWorker();
        self::assertSame(EmailStatus::Failed, $this->onlyEmail()->getStatus());

        $this->serviceIsDown = false;
        $this->client->request('GET', '/emails/'.$this->onlyEmail()->getId());
        $this->client->submitForm('ส่งอีกครั้ง');
        $this->runWorker();
        self::assertSame(EmailStatus::Sent, $this->onlyEmail()->getStatus());

        // Retrying the old failed message must not send the email a second time.
        $sent = \count(self::getMailerEvents());
        $this->runWorker('failed');
        self::assertCount($sent, self::getMailerEvents());
    }

    public function testInvalidEmailIsNotQueued(): void
    {
        $this->client->request('GET', '/contacts/'.$this->contact->getId().'/email');
        $this->client->submitForm('ส่ง');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('#outgoing_email_subject_error', 'กรุณากรอกข้อมูลช่องนี้');
        self::assertSame(0, $this->em->getRepository(OutgoingEmail::class)->count());
    }

    public function testContactWithoutAddressCannotBeEmailed(): void
    {
        $contact = (new Contact())->setFirstName('No')->setLastName('Address');
        $this->save($contact);

        $this->client->request('GET', '/contacts/'.$contact->getId());
        self::assertSelectorNotExists('a[href$="/email"]');
        $this->client->request('GET', '/contacts/'.$contact->getId().'/email');
        self::assertResponseStatusCodeSame(404);
    }

    public function testHourlyLimitPerTenant(): void
    {
        for ($i = 0; $i < 3; ++$i) {
            $this->send();
            self::assertResponseRedirects();
        }
        $this->send();

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form', 'ครบจำนวนที่กำหนดต่อชั่วโมง');
        self::assertSame(3, $this->em->getRepository(OutgoingEmail::class)->count());
    }

    public function testDeletingContactKeepsEmailHistory(): void
    {
        $this->send();
        $this->client->request('GET', '/contacts/'.$this->contact->getId());
        $this->client->submitForm('ลบ');
        self::assertResponseRedirects('/contacts');

        $email = $this->onlyEmail();
        self::assertNull($email->getContact());
        self::assertSame('grace@example.com', $email->getRecipient());
    }

    public function testOtherTenantCannotSeeResendOrWriteEmails(): void
    {
        $this->serviceIsDown = true;
        $this->send();
        $this->runWorker();
        $this->runWorker();
        $id = $this->onlyEmail()->getId();
        $contactId = $this->contact->getId();

        $other = new Tenant('Tenant B');
        $bob = new User('bob@example.com', $other);
        $bob->setPassword('unused');
        $this->save($other, $bob);
        $this->client->loginUser($bob);

        $this->client->request('GET', '/emails');
        self::assertSelectorTextContains('tbody', 'ยังไม่มีอีเมล');
        foreach ([['GET', "/emails/$id"], ['POST', "/emails/$id/resend"], ['GET', "/contacts/$contactId/email"]] as [$method, $path]) {
            $this->client->request($method, $path);
            self::assertResponseStatusCodeSame(404, $path);
        }
    }

    public function testWorkerOnlyReachesTheTenantThatQueuedTheMessage(): void
    {
        $email = (new OutgoingEmail($this->contact, self::EMAIL))->setSubject('S')->setBody('B');
        $other = new Tenant('Tenant B');
        $this->save($email, $other);

        $context = static::getContainer()->get(TenantContext::class);
        $context->runAs($other->getId(), fn () => static::getContainer()->get(MessageBusInterface::class)->dispatch(new SendContactEmail($email->getId())));
        $this->runWorker();

        self::assertEmailCount(0);
        self::assertSame($this->tenant->getId(), $context->getTenantId(), 'the worker restores the previous tenant');
        self::assertSame(EmailStatus::Queued, $this->onlyEmail()->getStatus());
    }

    private function send(): void
    {
        $this->client->request('GET', '/contacts/'.$this->contact->getId().'/email');
        $this->client->submitForm('ส่ง', ['outgoing_email[subject]' => 'Hello', 'outgoing_email[body]' => 'Hi']);
    }

    private function runWorker(string $transport = 'async'): void
    {
        $tester = new CommandTester((new Application(static::$kernel))->find('messenger:consume'));
        // --no-reset keeps the recorded emails available to assertions.
        $tester->execute(['receivers' => [$transport], '--limit' => 1, '--time-limit' => 2, '--no-reset' => true]);
    }

    private function onlyEmail(): OutgoingEmail
    {
        $this->em->clear();
        // The kernel clears the current tenant between requests and commands.
        $this->actInTenant($this->tenant);

        return $this->em->getRepository(OutgoingEmail::class)->findAll()[0];
    }
}
