<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Repository\MedicalHistoryRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MedicalHistoryRepository::class)]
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
    normalizationContext: ['groups' => ['medical_history:read']],
    denormalizationContext: ['groups' => ['medical_history:write']]
)]
#[ApiFilter(SearchFilter::class, properties: [
    'patient.lastname' => 'ipartial',
    'type' => 'exact',
    'isActive' => 'exact',
])]
class MedicalHistory
{
    public const TYPES = [
        'medical',
        'surgical',
        'family',
        'gynecological',
        'addiction',
        'allergy_detail',
        'vaccination',
        'other',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['medical_history:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Patient::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['medical_history:read', 'medical_history:write'])]
    #[Assert\NotNull(message: 'Le patient est obligatoire')]
    private ?Patient $patient = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['medical_history:read', 'medical_history:write'])]
    private ?User $recordedBy = null;

    #[ORM\Column(length: 30)]
    #[Groups(['medical_history:read', 'medical_history:write'])]
    #[Assert\NotBlank]
    #[Assert\Choice(choices: self::TYPES, message: 'Type d\'antécédent invalide')]
    private ?string $type = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups(['medical_history:read', 'medical_history:write'])]
    #[Assert\NotBlank(message: 'La description est obligatoire')]
    private ?string $description = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['medical_history:read', 'medical_history:write'])]
    #[Assert\Range(min: 1900, max: 2100)]
    private ?int $diagnosisYear = null;

    #[ORM\Column]
    #[Groups(['medical_history:read', 'medical_history:write'])]
    private bool $isActive = true;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['medical_history:read'])]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\PrePersist]
    public function initTimestamp(): void { $this->createdAt = new \DateTime(); }

    public function getId(): ?int { return $this->id; }

    public function getPatient(): ?Patient { return $this->patient; }
    public function setPatient(?Patient $patient): static { $this->patient = $patient; return $this; }

    public function getRecordedBy(): ?User { return $this->recordedBy; }
    public function setRecordedBy(?User $recordedBy): static { $this->recordedBy = $recordedBy; return $this; }

    public function getType(): ?string { return $this->type; }
    public function setType(string $type): static { $this->type = $type; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(string $description): static { $this->description = $description; return $this; }

    public function getDiagnosisYear(): ?int { return $this->diagnosisYear; }
    public function setDiagnosisYear(?int $diagnosisYear): static { $this->diagnosisYear = $diagnosisYear; return $this; }

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $isActive): static { $this->isActive = $isActive; return $this; }

    public function getCreatedAt(): ?\DateTimeInterface { return $this->createdAt; }
}
