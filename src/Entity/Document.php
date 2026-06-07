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
use App\Repository\DocumentRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DocumentRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_NURSE") or is_granted("ROLE_ADMIN")'),
        new Put(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Patch(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Delete(security: 'is_granted("ROLE_ADMIN")'),
    ],
    normalizationContext: ['groups' => ['document:read']],
    denormalizationContext: ['groups' => ['document:write']]
)]
#[ApiFilter(SearchFilter::class, properties: [
    'type' => 'exact',
    'patient.lastname' => 'ipartial',
])]
class Document
{
    public const TYPES = [
        'prescription',
        'lab_result',
        'imaging',
        'discharge_summary',
        'referral',
        'consent',
        'other',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['document:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Groups(['document:read', 'document:write'])]
    #[Assert\NotBlank(message: 'Le type de document est obligatoire')]
    #[Assert\Choice(choices: self::TYPES, message: 'Type de document invalide')]
    private ?string $type = null;

<<<<<<< HEAD
    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['document:read', 'document:write'])]
    private ?string $title = null;
=======
    #[ORM\Column(length: 100)]
    #[Groups(['document:read', 'document:write'])]
    private ?string $filePath = null;

    public function getId(): ?int
    {
        return $this->id;
    }
>>>>>>> 23a7d29dd2bdf74f3bd4c98c9dff45ecc030813c

    #[ORM\ManyToOne(targetEntity: Patient::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['document:read', 'document:write'])]
    #[Assert\NotNull(message: 'Le patient est obligatoire')]
    private ?Patient $patient = null;

<<<<<<< HEAD
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['document:read', 'document:write'])]
    private ?User $uploadedBy = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    #[Groups(['document:read'])]
    private ?\DateTimeInterface $uploadedAt = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['document:read'])]
    private ?string $originalName = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['document:read'])]
    private ?string $mimeType = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Groups(['document:read'])]
    private ?string $filePath = null;

    public function getId(): ?int { return $this->id; }

    public function getType(): ?string { return $this->type; }
    public function setType(string $type): static { $this->type = $type; return $this; }

    public function getTitle(): ?string { return $this->title; }
    public function setTitle(?string $title): static { $this->title = $title; return $this; }

    public function getPatient(): ?Patient { return $this->patient; }
    public function setPatient(?Patient $patient): static { $this->patient = $patient; return $this; }

    public function getUploadedBy(): ?User { return $this->uploadedBy; }
    public function setUploadedBy(?User $uploadedBy): static { $this->uploadedBy = $uploadedBy; return $this; }

    public function getUploadedAt(): ?\DateTimeInterface { return $this->uploadedAt; }
    public function setUploadedAt(?\DateTimeInterface $uploadedAt): static { $this->uploadedAt = $uploadedAt; return $this; }

    public function getOriginalName(): ?string { return $this->originalName; }
    public function setOriginalName(?string $originalName): static { $this->originalName = $originalName; return $this; }

    public function getMimeType(): ?string { return $this->mimeType; }
    public function setMimeType(?string $mimeType): static { $this->mimeType = $mimeType; return $this; }

    public function getFilePath(): ?string { return $this->filePath; }
    public function setFilePath(?string $filePath): static { $this->filePath = $filePath; return $this; }
=======
    public function setType(string $type): static
    {
        $this->type = $type;
        return $this;
    }

    public function getFilePath(): ?string
    {
        return $this->filePath;
    }

    public function setFilePath(string $filePath): static
    {
        $this->filePath = $filePath;
        return $this;
    }
>>>>>>> 23a7d29dd2bdf74f3bd4c98c9dff45ecc030813c
}
