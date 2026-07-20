<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Repository\ConsultationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ConsultationRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Put(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Patch(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Delete(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
    ],
    normalizationContext: ['groups' => ['consultation:read']],
    denormalizationContext: ['groups' => ['consultation:write']]
)]
#[ApiFilter(DateFilter::class, properties: ['consultationDate'])]
#[ApiFilter(OrderFilter::class, properties: ['consultationDate', 'price'])]
#[ApiFilter(SearchFilter::class, properties: [
    'patient.lastname' => 'ipartial',
    'user.lastname' => 'ipartial',
])]
class Consultation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['consultation:read', 'prescription:read', 'diagnosis:read'])]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['consultation:read', 'consultation:write'])]
    #[Assert\NotNull(message: 'La date de consultation est obligatoire')]
    private ?\DateTimeInterface $consultationDate = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['consultation:read', 'consultation:write'])]
    private ?string $details = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['consultation:read', 'consultation:write'])]
    private ?string $recommendations = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    #[Groups(['consultation:read', 'consultation:write'])]
    #[Assert\PositiveOrZero(message: 'Le prix doit être positif ou nul')]
    private ?string $price = null;

    #[ORM\ManyToOne(targetEntity: Patient::class, inversedBy: 'consultations')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['consultation:read', 'consultation:write', 'prescription:read'])]
    #[Assert\NotNull(message: 'Le patient est obligatoire')]
    private ?Patient $patient = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'consultations')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['consultation:read', 'consultation:write'])]
    #[Assert\NotNull(message: 'Le médecin est obligatoire')]
    private ?User $user = null;

    #[ORM\OneToMany(targetEntity: Prescription::class, mappedBy: 'consultation', cascade: ['persist', 'remove'])]
    #[Groups(['consultation:read'])]
    private Collection $prescriptions;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['consultation:read'])]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['consultation:read'])]
    private ?\DateTimeInterface $updatedAt = null;

    public function __construct()
    {
        $this->prescriptions = new ArrayCollection();
    }

    #[ORM\PrePersist]
    public function initTimestamps(): void
    {
        $this->createdAt = new \DateTime();
        $this->updatedAt = new \DateTime();
    }

    #[ORM\PreUpdate]
    public function updateTimestamp(): void { $this->updatedAt = new \DateTime(); }

    public function getId(): ?int { return $this->id; }

    public function getConsultationDate(): ?\DateTimeInterface { return $this->consultationDate; }
    public function setConsultationDate(\DateTimeInterface $consultationDate): static { $this->consultationDate = $consultationDate; return $this; }

    public function getDetails(): ?string { return $this->details; }
    public function setDetails(?string $details): static { $this->details = $details; return $this; }

    public function getRecommendations(): ?string { return $this->recommendations; }
    public function setRecommendations(?string $recommendations): static { $this->recommendations = $recommendations; return $this; }

    public function getPrice(): ?string { return $this->price; }
    public function setPrice(?string $price): static { $this->price = $price; return $this; }

    public function getPatient(): ?Patient { return $this->patient; }
    public function setPatient(?Patient $patient): static { $this->patient = $patient; return $this; }

    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $user): static { $this->user = $user; return $this; }

    public function getPrescriptions(): Collection { return $this->prescriptions; }
    public function addPrescription(Prescription $prescription): static
    {
        if (!$this->prescriptions->contains($prescription)) {
            $this->prescriptions->add($prescription);
            $prescription->setConsultation($this);
        }
        return $this;
    }
    public function removePrescription(Prescription $prescription): static
    {
        if ($this->prescriptions->removeElement($prescription) && $prescription->getConsultation() === $this) {
            $prescription->setConsultation(null);
        }
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeInterface { return $this->updatedAt; }
}
