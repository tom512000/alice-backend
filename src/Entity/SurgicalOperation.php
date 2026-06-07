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
use App\Repository\SurgicalOperationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SurgicalOperationRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Put(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Patch(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Delete(security: 'is_granted("ROLE_ADMIN")'),
    ],
    normalizationContext: ['groups' => ['surgical_operation:read']],
    denormalizationContext: ['groups' => ['surgical_operation:write']]
)]
#[ApiFilter(DateFilter::class, properties: ['scheduledAt', 'performedAt'])]
#[ApiFilter(OrderFilter::class, properties: ['scheduledAt', 'status'])]
#[ApiFilter(SearchFilter::class, properties: [
    'patient.lastname' => 'ipartial',
    'leadSurgeon.lastname' => 'ipartial',
    'status' => 'exact',
    'operationType' => 'ipartial',
])]
class SurgicalOperation
{
    public const STATUSES = ['scheduled', 'performed', 'cancelled', 'postponed'];
    public const ANESTHESIA_TYPES = ['générale', 'locorégionale', 'rachianesthésie', 'péridurale', 'locale', 'sédation'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['surgical_operation:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Patient::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['surgical_operation:read', 'surgical_operation:write'])]
    #[Assert\NotNull(message: 'Le patient est obligatoire')]
    private ?Patient $patient = null;

    #[ORM\ManyToOne(targetEntity: Stay::class)]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['surgical_operation:read', 'surgical_operation:write'])]
    private ?Stay $stay = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['surgical_operation:read', 'surgical_operation:write'])]
    #[Assert\NotNull(message: 'Le chirurgien principal est obligatoire')]
    private ?User $leadSurgeon = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['surgical_operation:read', 'surgical_operation:write'])]
    private ?User $anesthesiologist = null;

    #[ORM\Column(length: 255)]
    #[Groups(['surgical_operation:read', 'surgical_operation:write'])]
    #[Assert\NotBlank(message: 'Le type d\'intervention est obligatoire')]
    private ?string $operationType = null;

    #[ORM\Column(length: 20, nullable: false)]
    #[Groups(['surgical_operation:read', 'surgical_operation:write'])]
    #[Assert\Choice(choices: self::STATUSES, message: 'Statut invalide')]
    private string $status = 'scheduled';

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['surgical_operation:read', 'surgical_operation:write'])]
    #[Assert\NotNull(message: 'La date programmée est obligatoire')]
    private ?\DateTimeInterface $scheduledAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    #[Groups(['surgical_operation:read', 'surgical_operation:write'])]
    private ?\DateTimeInterface $performedAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['surgical_operation:read', 'surgical_operation:write'])]
    #[Assert\Positive(message: 'La durée doit être positive')]
    private ?int $durationMinutes = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['surgical_operation:read', 'surgical_operation:write'])]
    private ?string $operatingRoom = null;

    #[ORM\Column(length: 30, nullable: true)]
    #[Groups(['surgical_operation:read', 'surgical_operation:write'])]
    #[Assert\Choice(choices: self::ANESTHESIA_TYPES, message: 'Type d\'anesthésie invalide')]
    private ?string $anesthesiaType = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Groups(['surgical_operation:read', 'surgical_operation:write'])]
    private ?string $ccamCode = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['surgical_operation:read', 'surgical_operation:write'])]
    private ?string $preoperativeNotes = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['surgical_operation:read', 'surgical_operation:write'])]
    private ?string $operativeReport = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['surgical_operation:read', 'surgical_operation:write'])]
    private ?string $complications = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['surgical_operation:read'])]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['surgical_operation:read'])]
    private ?\DateTimeInterface $updatedAt = null;

    #[ORM\PrePersist]
    public function initTimestamps(): void
    {
        $this->createdAt = new \DateTime();
        $this->updatedAt = new \DateTime();
    }

    #[ORM\PreUpdate]
    public function updateTimestamp(): void { $this->updatedAt = new \DateTime(); }

    public function getId(): ?int { return $this->id; }

    public function getPatient(): ?Patient { return $this->patient; }
    public function setPatient(?Patient $patient): static { $this->patient = $patient; return $this; }

    public function getStay(): ?Stay { return $this->stay; }
    public function setStay(?Stay $stay): static { $this->stay = $stay; return $this; }

    public function getLeadSurgeon(): ?User { return $this->leadSurgeon; }
    public function setLeadSurgeon(?User $leadSurgeon): static { $this->leadSurgeon = $leadSurgeon; return $this; }

    public function getAnesthesiologist(): ?User { return $this->anesthesiologist; }
    public function setAnesthesiologist(?User $anesthesiologist): static { $this->anesthesiologist = $anesthesiologist; return $this; }

    public function getOperationType(): ?string { return $this->operationType; }
    public function setOperationType(string $operationType): static { $this->operationType = $operationType; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }

    public function getScheduledAt(): ?\DateTimeInterface { return $this->scheduledAt; }
    public function setScheduledAt(\DateTimeInterface $scheduledAt): static { $this->scheduledAt = $scheduledAt; return $this; }

    public function getPerformedAt(): ?\DateTimeInterface { return $this->performedAt; }
    public function setPerformedAt(?\DateTimeInterface $performedAt): static { $this->performedAt = $performedAt; return $this; }

    public function getDurationMinutes(): ?int { return $this->durationMinutes; }
    public function setDurationMinutes(?int $durationMinutes): static { $this->durationMinutes = $durationMinutes; return $this; }

    public function getOperatingRoom(): ?string { return $this->operatingRoom; }
    public function setOperatingRoom(?string $operatingRoom): static { $this->operatingRoom = $operatingRoom; return $this; }

    public function getAnesthesiaType(): ?string { return $this->anesthesiaType; }
    public function setAnesthesiaType(?string $anesthesiaType): static { $this->anesthesiaType = $anesthesiaType; return $this; }

    public function getCcamCode(): ?string { return $this->ccamCode; }
    public function setCcamCode(?string $ccamCode): static { $this->ccamCode = $ccamCode; return $this; }

    public function getPreoperativeNotes(): ?string { return $this->preoperativeNotes; }
    public function setPreoperativeNotes(?string $preoperativeNotes): static { $this->preoperativeNotes = $preoperativeNotes; return $this; }

    public function getOperativeReport(): ?string { return $this->operativeReport; }
    public function setOperativeReport(?string $operativeReport): static { $this->operativeReport = $operativeReport; return $this; }

    public function getComplications(): ?string { return $this->complications; }
    public function setComplications(?string $complications): static { $this->complications = $complications; return $this; }

    public function getCreatedAt(): ?\DateTimeInterface { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeInterface { return $this->updatedAt; }
}
