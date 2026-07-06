<?php

namespace App\Entity;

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
use App\Repository\Icd10CodeRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Référentiel de la Classification Internationale des Maladies, 10e révision (CIM-10 / ICD-10).
 * Utilisé pour coder les diagnostics de façon normalisée (recherche par code ou libellé).
 */
#[ORM\Entity(repositoryClass: Icd10CodeRepository::class)]
#[UniqueEntity(fields: ['code'], message: 'Ce code CIM-10 existe déjà')]
#[ApiResource(
    shortName: 'Icd10Code',
    operations: [
        new GetCollection(),
        new Get(),
        new Post(security: 'is_granted("ROLE_ADMIN")'),
        new Put(security: 'is_granted("ROLE_ADMIN")'),
        new Patch(security: 'is_granted("ROLE_ADMIN")'),
        new Delete(security: 'is_granted("ROLE_ADMIN")'),
    ],
    normalizationContext: ['groups' => ['icd10:read']],
    denormalizationContext: ['groups' => ['icd10:write']],
    order: ['code' => 'ASC'],
)]
#[ApiFilter(SearchFilter::class, properties: [
    'code' => 'start',
    'label' => 'ipartial',
    'chapter' => 'exact',
])]
#[ApiFilter(OrderFilter::class, properties: ['code', 'label'])]
class Icd10Code
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['icd10:read'])]
    private ?int $id = null;

    /** Code CIM-10, ex. "E11.9". */
    #[ORM\Column(length: 10, unique: true)]
    #[Groups(['icd10:read', 'icd10:write'])]
    #[Assert\NotBlank(message: 'Le code CIM-10 est obligatoire')]
    #[Assert\Regex(pattern: '/^[A-Z]\d{2}(\.\d{1,2})?$/', message: 'Format de code CIM-10 invalide (ex. E11.9)')]
    private ?string $code = null;

    #[ORM\Column(length: 255)]
    #[Groups(['icd10:read', 'icd10:write'])]
    #[Assert\NotBlank(message: 'Le libellé est obligatoire')]
    private ?string $label = null;

    /** Chapitre / catégorie CIM-10, ex. "IV — Maladies endocriniennes". */
    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['icd10:read', 'icd10:write'])]
    private ?string $chapter = null;

    public function getId(): ?int { return $this->id; }

    public function getCode(): ?string { return $this->code; }
    public function setCode(string $code): static { $this->code = $code; return $this; }

    public function getLabel(): ?string { return $this->label; }
    public function setLabel(string $label): static { $this->label = $label; return $this; }

    public function getChapter(): ?string { return $this->chapter; }
    public function setChapter(?string $chapter): static { $this->chapter = $chapter; return $this; }
}
