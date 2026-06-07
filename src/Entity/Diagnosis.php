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
use App\Repository\DiagnosisRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DiagnosisRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Put(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Patch(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Delete(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
    ],
    normalizationContext: ['groups' => ['diagnosis:read']],
    denormalizationContext: ['groups' => ['diagnosis:write']]
)]
#[ApiFilter(DateFilter::class, properties: ['diagnosedAt'])]
#[ApiFilter(OrderFilter::class, properties: ['diagnosedAt', 'type'])]
#[ApiFilter(SearchFilter::class, properties: [
    'patient.lastname' => 'ipartial',
    'icd10Code' => 'exact',
    'label' => 'ipartial',
    'type' => 'exact',
    'certainty' => 'exact',
])]
class Diagnosis
{
    public const TYPES = ['principal', 'associated', 'secondary', 'complication', 'differential'];
    public const CERTAINTIES = ['confirmed', 'suspected', 'excluded'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['diagnosis:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Patient::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['diagnosis:read', 'diagnosis:write'])]
    #[Assert\NotNull(message: 'Le patient est obligatoire')]
    private ?Patient $patient = null;

    #[ORM\ManyToOne(targetEntity: Consultation::class)]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['diagnosis:read', 'diagnosis:write'])]
    private ?Consultation $consultation = null;

    #[ORM\ManyToOne(targetEntity: Stay::class)]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['diagnosis:read', 'diagnosis:write'])]
    private ?Stay $stay = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['diagnosis:read', 'diagnosis:write'])]
    #[Assert\NotNull(message: 'Le médecin est obligatoire')]
    private ?User $physician = null;

    #[ORM\Column(length: 10, nullable: true)]
    #[Groups(['diagnosis:read', 'diagnosis:write'])]
    private ?string $icd10Code = null;

    #[ORM\Column(length: 255)]
    #[Groups(['diagnosis:read', 'diagnosis:write'])]
    #[Assert\NotBlank(message: 'Le libellé du diagnostic est obligatoire')]
    private ?string $label = null;

    #[ORM\Column(length: 20)]
    #[Groups(['diagnosis:read', 'diagnosis:write'])]
    #[Assert\Choice(choices: self::TYPES, message: 'Type de diagnostic invalide')]
    private string $type = 'principal';

    #[ORM\Column(length: 15)]
    #[Groups(['diagnosis:read', 'diagnosis:write'])]
    #[Assert\Choice(choices: self::CERTAINTIES, message: 'Certitude invalide')]
    private string $certainty = 'confirmed';

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['diagnosis:read', 'diagnosis:write'])]
    #[Assert\NotNull]
    private ?\DateTimeInterface $diagnosedAt = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['diagnosis:read', 'diagnosis:write'])]
    private ?string $notes = null;

    public function getId(): ?int { return $this->id; }

    public function getPatient(): ?Patient { return $this->patient; }
    public function setPatient(?Patient $patient): static { $this->patient = $patient; return $this; }

    public function getConsultation(): ?Consultation { return $this->consultation; }
    public function setConsultation(?Consultation $consultation): static { $this->consultation = $consultation; return $this; }

    public function getStay(): ?Stay { return $this->stay; }
    public function setStay(?Stay $stay): static { $this->stay = $stay; return $this; }

    public function getPhysician(): ?User { return $this->physician; }
    public function setPhysician(?User $physician): static { $this->physician = $physician; return $this; }

    public function getIcd10Code(): ?string { return $this->icd10Code; }
    public function setIcd10Code(?string $icd10Code): static { $this->icd10Code = $icd10Code; return $this; }

    public function getLabel(): ?string { return $this->label; }
    public function setLabel(string $label): static { $this->label = $label; return $this; }

    public function getType(): string { return $this->type; }
    public function setType(string $type): static { $this->type = $type; return $this; }

    public function getCertainty(): string { return $this->certainty; }
    public function setCertainty(string $certainty): static { $this->certainty = $certainty; return $this; }

    public function getDiagnosedAt(): ?\DateTimeInterface { return $this->diagnosedAt; }
    public function setDiagnosedAt(\DateTimeInterface $diagnosedAt): static { $this->diagnosedAt = $diagnosedAt; return $this; }

    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $notes): static { $this->notes = $notes; return $this; }
}
