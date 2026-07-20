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
use App\Repository\ConsentRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Consentement du patient (RGPD / droits des personnes) : traçabilité du recueil
 * du consentement pour le soin, le partage de données, l'alimentation du DMP, la recherche.
 */
#[ORM\Entity(repositoryClass: ConsentRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_NURSE") or is_granted("ROLE_ADMIN")'),
        new Put(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Patch(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Delete(security: 'is_granted("ROLE_ADMIN")'),
    ],
    normalizationContext: ['groups' => ['consent:read']],
    denormalizationContext: ['groups' => ['consent:write']],
    order: ['recordedAt' => 'DESC'],
)]
#[ApiFilter(SearchFilter::class, properties: [
    'patient' => 'exact',
    'type' => 'exact',
    'status' => 'exact',
])]
class Consent
{
    public const TYPES = ['care', 'data_sharing', 'dmp', 'research', 'mssante'];
    public const STATUSES = ['granted', 'refused', 'withdrawn'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['consent:read', 'patient:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Patient::class, inversedBy: 'consents')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['consent:read', 'consent:write'])]
    #[Assert\NotNull(message: 'Le patient est obligatoire')]
    private ?Patient $patient = null;

    #[ORM\Column(length: 20)]
    #[Groups(['consent:read', 'consent:write', 'patient:read'])]
    #[Assert\Choice(choices: self::TYPES, message: 'Type de consentement invalide')]
    private string $type = 'care';

    #[ORM\Column(length: 15)]
    #[Groups(['consent:read', 'consent:write', 'patient:read'])]
    #[Assert\Choice(choices: self::STATUSES, message: 'Statut de consentement invalide')]
    private string $status = 'granted';

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['consent:read', 'consent:write', 'patient:read'])]
    #[Assert\NotNull(message: 'La date de recueil est obligatoire')]
    private ?\DateTimeInterface $recordedAt = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['consent:read', 'consent:write'])]
    private ?string $notes = null;

    public function getId(): ?int { return $this->id; }

    public function getPatient(): ?Patient { return $this->patient; }
    public function setPatient(?Patient $patient): static { $this->patient = $patient; return $this; }

    public function getType(): string { return $this->type; }
    public function setType(string $type): static { $this->type = $type; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }

    public function getRecordedAt(): ?\DateTimeInterface { return $this->recordedAt; }
    public function setRecordedAt(\DateTimeInterface $recordedAt): static { $this->recordedAt = $recordedAt; return $this; }

    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $notes): static { $this->notes = $notes; return $this; }
}
