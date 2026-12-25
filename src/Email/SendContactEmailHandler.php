<?php

namespace App\Email;

use App\Enum\EmailStatus;
use App\Message\SendContactEmail;
use App\Repository\OutgoingEmailRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Address;

#[AsMessageHandler]
final readonly class SendContactEmailHandler
{
    public function __construct(
        private OutgoingEmailRepository $emails,
        private EntityManagerInterface $em,
        private MailerInterface $mailer,
        #[Autowire(env: 'MAILER_FROM')] private string $from,
    ) {
    }

    public function __invoke(SendContactEmail $message): void
    {
        // Not find(): it can return a record already in memory without applying the tenant filter.
        $email = $this->emails->findOneBy(['id' => $message->emailId]);

        // Already sent, for example when an old failed message is retried after a manual resend.
        if (null === $email || EmailStatus::Sent === $email->getStatus()) {
            return;
        }

        // Email services only accept senders on a verified domain, so replies reach the user through Reply-To.
        $this->mailer->send((new TemplatedEmail())
            ->from(new Address($this->from, $email->getTenant()->getName()))
            ->replyTo($email->getSender())
            ->to($email->getRecipient())
            ->subject($email->getSubject())
            ->htmlTemplate('emails/contact.html.twig')
            ->textTemplate('emails/contact.txt.twig')
            ->context(['subject' => $email->getSubject(), 'body' => $email->getBody()]));

        $email->markSent();
        $this->em->flush();
    }
}
