<?php

namespace App\Entity;

use App\Repository\ContactRepository;
use App\Tenancy\TenantOwned;
use App\Tenancy\TenantOwnedTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ContactRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Contact implements TenantOwned
{
    use TenantOwnedTrait;

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank, Assert\Length(max: 100)]
    private ?string $firstName = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank, Assert\Length(max: 100)]
    private ?string $lastName = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Assert\Email, Assert\Length(max: 180)]
    private ?string $email = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Length(max: 50)]
    private ?string $phone = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $jobTitle = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Assert\Length(max: 10000)]
    private ?string $notes = null;

    #[ORM\ManyToOne(inversedBy: 'contacts')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Company $company = null;

    /** @var Collection<int, Deal> */
    #[ORM\OneToMany(targetEntity: Deal::class, mappedBy: 'contact')]
    #[ORM\OrderBy(['id' => 'DESC'])]
    private Collection $deals;

    /** @var Collection<int, OutgoingEmail> */
    #[ORM\OneToMany(targetEntity: OutgoingEmail::class, mappedBy: 'contact')]
    #[ORM\OrderBy(['id' => 'DESC'])]
    private Collection $emails;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->deals = new ArrayCollection();
        $this->emails = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(?string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(?string $lastName): static
    {
        $this->lastName = $lastName;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    public function getJobTitle(): ?string
    {
        return $this->jobTitle;
    }

    public function setJobTitle(?string $jobTitle): static
    {
        $this->jobTitle = $jobTitle;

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

    public function getFullName(): string
    {
        return trim($this->firstName.' '.$this->lastName);
    }

    /** @return Collection<int, Deal> */
    public function getDeals(): Collection
    {
        return $this->deals;
    }

    /** @return Collection<int, OutgoingEmail> */
    public function getEmails(): Collection
    {
        return $this->emails;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** SQLite does not enforce ON DELETE SET NULL by default, so unlink related records here too. */
    #[ORM\PreRemove]
    public function unlinkRelated(): void
    {
        foreach ($this->deals as $item) {
            $item->setContact(null);
        }
        foreach ($this->emails as $item) {
            $item->setContact(null);
        }
    }
}
