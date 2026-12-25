<?php

namespace App\Entity;

use App\Enum\EmailStatus;
use App\Repository\OutgoingEmailRepository;
use App\Tenancy\TenantOwned;
use App\Tenancy\TenantOwnedTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * An email from a user to a contact, kept as history.
 *
 * Both addresses are copies, so the history stays correct when the contact or user changes.
 */
#[ORM\Entity(repositoryClass: OutgoingEmailRepository::class)]
class OutgoingEmail implements TenantOwned
{
    use TenantOwnedTrait;

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'emails')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Contact $contact;

    #[ORM\Column(length: 180)]
    private string $recipient;

    #[ORM\Column(length: 180)]
    private string $sender;

    #[ORM\Column(length: 200)]
    #[Assert\NotBlank, Assert\Length(max: 200)]
    private ?string $subject = null;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank, Assert\Length(max: 20000)]
    private ?string $body = null;

    #[ORM\Column(length: 20, enumType: EmailStatus::class)]
    private EmailStatus $status = EmailStatus::Queued;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $sentAt = null;

    public function __construct(Contact $contact, string $sender)
    {
        $this->contact = $contact;
        $this->recipient = $contact->getEmail() ?? throw new \InvalidArgumentException('The contact has no email address.');
        $this->sender = $sender;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getContact(): ?Contact
    {
        return $this->contact;
    }

    public function setContact(?Contact $contact): static
    {
        $this->contact = $contact;

        return $this;
    }

    public function getRecipient(): string
    {
        return $this->recipient;
    }

    public function getSender(): string
    {
        return $this->sender;
    }

    public function getSubject(): ?string
    {
        return $this->subject;
    }

    public function setSubject(?string $subject): static
    {
        $this->subject = $subject;

        return $this;
    }

    public function getBody(): ?string
    {
        return $this->body;
    }

    public function setBody(?string $body): static
    {
        $this->body = $body;

        return $this;
    }

    public function getStatus(): EmailStatus
    {
        return $this->status;
    }

    public function markQueued(): void
    {
        $this->status = EmailStatus::Queued;
    }

    public function markSent(): void
    {
        $this->status = EmailStatus::Sent;
        $this->sentAt = new \DateTimeImmutable();
    }

    public function markFailed(): void
    {
        $this->status = EmailStatus::Failed;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getSentAt(): ?\DateTimeImmutable
    {
        return $this->sentAt;
    }
}
