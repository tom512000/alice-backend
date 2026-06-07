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
use App\Repository\MedicalExamRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MedicalExamRepository::class)]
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
    normalizationContext: ['groups' => ['medical_exam:read']],
    denormalizationContext: ['groups' => ['medical_exam:write']]
)]
#[ApiFilter(DateFilter::class, properties: ['requestDate', 'resultDate'])]
#[ApiFilter(OrderFilter::class, properties: ['requestDate', 'type'])]
#[ApiFilter(SearchFilter::class, properties: [
    'patient.lastname' => 'ipartial',
    'type' => 'exact',
    'prescribedBy.lastname' => 'ipartial',
])]
class MedicalExam
{
    public const TYPES = [
        'blood_test',
        'imaging',
        'ecg',
        'endoscopy',
        'biopsy',
        'urinalysis',
        'microbiology',
        'other',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['medical_exam:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Patient::class, inversedBy: 'medicalExams')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['medical_exam:read', 'medical_exam:write'])]
    #[Assert\NotNull(message: 'Le patient est obligatoire')]
    private ?Patient $patient = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['medical_exam:read', 'medical_exam:write'])]
    #[Assert\NotNull(message: 'Le prescripteur est obligatoire')]
    private ?User $prescribedBy = null;

    #[ORM\Column(length: 50)]
    #[Groups(['medical_exam:read', 'medical_exam:write'])]
    #[Assert\NotBlank(message: 'Le type d\'examen est obligatoire')]
    #[Assert\Choice(choices: self::TYPES, message: 'Type d\'examen invalide')]
    private ?string $type = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Groups(['medical_exam:read', 'medical_exam:write'])]
    #[Assert\NotNull(message: 'La date de demande est obligatoire')]
    private ?\DateTimeInterface $requestDate = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    #[Groups(['medical_exam:read', 'medical_exam:write'])]
    private ?\DateTimeInterface $resultDate = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['medical_exam:read', 'medical_exam:write'])]
    private ?string $description = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['medical_exam:read', 'medical_exam:write'])]
    private ?string $results = null;

    #[ORM\ManyToOne(targetEntity: Consultation::class)]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['medical_exam:read', 'medical_exam:write'])]
    private ?Consultation $consultation = null;

    #[ORM\ManyToOne(targetEntity: Stay::class)]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['medical_exam:read', 'medical_exam:write'])]
    private ?Stay $stay = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['medical_exam:read'])]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['medical_exam:read'])]
    private ?\DateTimeInterface $updatedAt = null;

    #[ORM\PrePersist]
    public function initTimestamps(): void
    {
        $this->createdAt = new \DateTime();
        $this->updatedAt = new \DateTime();
    }

    #[ORM\PreUpdate]
    public function updateTimestamp(): void
    {
        $this->updatedAt = new \DateTime();
    }

    public function getId(): ?int { return $this->id; }

    public function getPatient(): ?Patient { return $this->patient; }
    public function setPatient(?Patient $patient): static { $this->patient = $patient; return $this; }

    public function getPrescribedBy(): ?User { return $this->prescribedBy; }
    public function setPrescribedBy(?User $prescribedBy): static { $this->prescribedBy = $prescribedBy; return $this; }

    public function getType(): ?string { return $this->type; }
    public function setType(string $type): static { $this->type = $type; return $this; }

    public function getRequestDate(): ?\DateTimeInterface { return $this->requestDate; }
    public function setRequestDate(\DateTimeInterface $requestDate): static { $this->requestDate = $requestDate; return $this; }

    public function getResultDate(): ?\DateTimeInterface { return $this->resultDate; }
    public function setResultDate(?\DateTimeInterface $resultDate): static { $this->resultDate = $resultDate; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }

    public function getResults(): ?string { return $this->results; }
    public function setResults(?string $results): static { $this->results = $results; return $this; }

    public function getConsultation(): ?Consultation { return $this->consultation; }
    public function setConsultation(?Consultation $consultation): static { $this->consultation = $consultation; return $this; }

    public function getStay(): ?Stay { return $this->stay; }
    public function setStay(?Stay $stay): static { $this->stay = $stay; return $this; }

    public function getCreatedAt(): ?\DateTimeInterface { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeInterface { return $this->updatedAt; }
}
