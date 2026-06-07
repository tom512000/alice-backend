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
use App\Repository\VitalSignRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: VitalSignRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(security: 'is_granted("ROLE_NURSE") or is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Put(security: 'is_granted("ROLE_NURSE") or is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Patch(security: 'is_granted("ROLE_NURSE") or is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Delete(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
    ],
    normalizationContext: ['groups' => ['vital_sign:read']],
    denormalizationContext: ['groups' => ['vital_sign:write']]
)]
#[ApiFilter(DateFilter::class, properties: ['recordedAt'])]
#[ApiFilter(OrderFilter::class, properties: ['recordedAt'])]
#[ApiFilter(SearchFilter::class, properties: ['patient.lastname' => 'ipartial'])]
class VitalSign
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['vital_sign:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Patient::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['vital_sign:read', 'vital_sign:write'])]
    #[Assert\NotNull(message: 'Le patient est obligatoire')]
    private ?Patient $patient = null;

    #[ORM\ManyToOne(targetEntity: Stay::class)]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['vital_sign:read', 'vital_sign:write'])]
    private ?Stay $stay = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['vital_sign:read', 'vital_sign:write'])]
    #[Assert\NotNull(message: 'Le soignant est obligatoire')]
    private ?User $recordedBy = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['vital_sign:read', 'vital_sign:write'])]
    #[Assert\NotNull(message: 'La date de mesure est obligatoire')]
    private ?\DateTimeInterface $recordedAt = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 4, scale: 1, nullable: true)]
    #[Groups(['vital_sign:read', 'vital_sign:write'])]
    #[Assert\Range(min: 30, max: 45, notInRangeMessage: 'Température entre 30°C et 45°C')]
    private ?string $temperature = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['vital_sign:read', 'vital_sign:write'])]
    #[Assert\Range(min: 50, max: 300, notInRangeMessage: 'TA systolique entre 50 et 300 mmHg')]
    private ?int $systolicBp = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['vital_sign:read', 'vital_sign:write'])]
    #[Assert\Range(min: 20, max: 200, notInRangeMessage: 'TA diastolique entre 20 et 200 mmHg')]
    private ?int $diastolicBp = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['vital_sign:read', 'vital_sign:write'])]
    #[Assert\Range(min: 20, max: 300, notInRangeMessage: 'FC entre 20 et 300 bpm')]
    private ?int $heartRate = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 4, scale: 1, nullable: true)]
    #[Groups(['vital_sign:read', 'vital_sign:write'])]
    #[Assert\Range(min: 50, max: 100, notInRangeMessage: 'SpO2 entre 50% et 100%')]
    private ?string $oxygenSaturation = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['vital_sign:read', 'vital_sign:write'])]
    #[Assert\Range(min: 5, max: 60, notInRangeMessage: 'FR entre 5 et 60 /min')]
    private ?int $respiratoryRate = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 1, nullable: true)]
    #[Groups(['vital_sign:read', 'vital_sign:write'])]
    #[Assert\Positive(message: 'Le poids doit être positif')]
    private ?string $weight = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 1, nullable: true)]
    #[Groups(['vital_sign:read', 'vital_sign:write'])]
    #[Assert\Positive(message: 'La taille doit être positive')]
    private ?string $height = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 2, nullable: true)]
    #[Groups(['vital_sign:read', 'vital_sign:write'])]
    #[Assert\Positive(message: 'La glycémie doit être positive')]
    private ?string $bloodGlucose = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['vital_sign:read', 'vital_sign:write'])]
    #[Assert\Range(min: 0, max: 10, notInRangeMessage: 'EVA entre 0 et 10')]
    private ?int $painScore = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['vital_sign:read', 'vital_sign:write'])]
    private ?string $notes = null;

    public function getId(): ?int { return $this->id; }

    public function getPatient(): ?Patient { return $this->patient; }
    public function setPatient(?Patient $patient): static { $this->patient = $patient; return $this; }

    public function getStay(): ?Stay { return $this->stay; }
    public function setStay(?Stay $stay): static { $this->stay = $stay; return $this; }

    public function getRecordedBy(): ?User { return $this->recordedBy; }
    public function setRecordedBy(?User $recordedBy): static { $this->recordedBy = $recordedBy; return $this; }

    public function getRecordedAt(): ?\DateTimeInterface { return $this->recordedAt; }
    public function setRecordedAt(\DateTimeInterface $recordedAt): static { $this->recordedAt = $recordedAt; return $this; }

    public function getTemperature(): ?string { return $this->temperature; }
    public function setTemperature(?string $temperature): static { $this->temperature = $temperature; return $this; }

    public function getSystolicBp(): ?int { return $this->systolicBp; }
    public function setSystolicBp(?int $systolicBp): static { $this->systolicBp = $systolicBp; return $this; }

    public function getDiastolicBp(): ?int { return $this->diastolicBp; }
    public function setDiastolicBp(?int $diastolicBp): static { $this->diastolicBp = $diastolicBp; return $this; }

    public function getHeartRate(): ?int { return $this->heartRate; }
    public function setHeartRate(?int $heartRate): static { $this->heartRate = $heartRate; return $this; }

    public function getOxygenSaturation(): ?string { return $this->oxygenSaturation; }
    public function setOxygenSaturation(?string $oxygenSaturation): static { $this->oxygenSaturation = $oxygenSaturation; return $this; }

    public function getRespiratoryRate(): ?int { return $this->respiratoryRate; }
    public function setRespiratoryRate(?int $respiratoryRate): static { $this->respiratoryRate = $respiratoryRate; return $this; }

    public function getWeight(): ?string { return $this->weight; }
    public function setWeight(?string $weight): static { $this->weight = $weight; return $this; }

    public function getHeight(): ?string { return $this->height; }
    public function setHeight(?string $height): static { $this->height = $height; return $this; }

    public function getBloodGlucose(): ?string { return $this->bloodGlucose; }
    public function setBloodGlucose(?string $bloodGlucose): static { $this->bloodGlucose = $bloodGlucose; return $this; }

    public function getPainScore(): ?int { return $this->painScore; }
    public function setPainScore(?int $painScore): static { $this->painScore = $painScore; return $this; }

    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $notes): static { $this->notes = $notes; return $this; }
}
