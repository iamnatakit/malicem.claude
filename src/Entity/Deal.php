<?php

namespace App\Entity;

use App\Enum\DealStage;
use App\Repository\DealRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DealRepository::class)]
class Deal
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank, Assert\Length(max: 180)]
    private ?string $title = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    #[Assert\NotBlank, Assert\Range(min: 0, max: 9999999999.99)]
    private ?string $amount = '0.00';

    #[ORM\Column(length: 20, enumType: DealStage::class)]
    #[Assert\NotNull]
    private ?DealStage $stage = DealStage::Lead;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    // Browsers submit Gregorian years, so a year this large is a Buddhist year typed by mistake.
    #[Assert\LessThan('2400-01-01', message: 'ปีนี้น่าจะเป็น พ.ศ. กรุณากรอกปีเป็น ค.ศ. เช่น 2027 คือ พ.ศ. 2570')]
    private ?\DateTimeImmutable $expectedCloseDate = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\Length(max: 10000)]
    private ?string $notes = null;

    #[ORM\ManyToOne(inversedBy: 'deals')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Company $company = null;

    #[ORM\ManyToOne(inversedBy: 'deals')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Contact $contact = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getAmount(): ?string
    {
        return $this->amount;
    }

    public function setAmount(?string $amount): static
    {
        $this->amount = $amount;

        return $this;
    }

    public function getStage(): ?DealStage
    {
        return $this->stage;
    }

    public function setStage(?DealStage $stage): static
    {
        $this->stage = $stage;

        return $this;
    }

    public function getExpectedCloseDate(): ?\DateTimeImmutable
    {
        return $this->expectedCloseDate;
    }

    public function setExpectedCloseDate(?\DateTimeImmutable $expectedCloseDate): static
    {
        $this->expectedCloseDate = $expectedCloseDate;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;

        return $this;
    }

    public function getCompany(): ?Company
    {
        return $this->company;
    }

    public function setCompany(?Company $company): static
    {
        $this->company = $company;

        return $this;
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

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
