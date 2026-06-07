<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Repository\TreatPersonRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: TreatPersonRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Put(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Patch(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Delete(security: 'is_granted("ROLE_ADMIN")'),
    ],
    normalizationContext: ['groups' => ['treatperson:read']],
    denormalizationContext: ['groups' => ['treatperson:write']]
)]
class TreatPerson
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['treatperson:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Patient::class)]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['treatperson:read', 'treatperson:write'])]
    private ?Patient $patient = null;

    #[ORM\Column(length: 100)]
    #[Groups(['treatperson:read', 'treatperson:write'])]
    #[Assert\NotBlank(message: 'Le nom est obligatoire')]
    private ?string $lastName = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['treatperson:read', 'treatperson:write'])]
    private ?string $firstName = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['treatperson:read', 'treatperson:write'])]
    private ?string $relationship = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Groups(['treatperson:read', 'treatperson:write'])]
    private ?string $phone = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['treatperson:read', 'treatperson:write'])]
    private ?string $personNumber = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Groups(['treatperson:read', 'treatperson:write'])]
    #[Assert\NotNull(message: 'La date de début est obligatoire')]
    private ?\DateTimeInterface $initialDate = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    #[Groups(['treatperson:read', 'treatperson:write'])]
    private ?\DateTimeInterface $finalDate = null;

    public function getId(): ?int { return $this->id; }

    public function getPatient(): ?Patient { return $this->patient; }
    public function setPatient(?Patient $patient): static { $this->patient = $patient; return $this; }

    public function getLastName(): ?string { return $this->lastName; }
    public function setLastName(string $lastName): static { $this->lastName = $lastName; return $this; }

    public function getFirstName(): ?string { return $this->firstName; }
    public function setFirstName(?string $firstName): static { $this->firstName = $firstName; return $this; }

    public function getRelationship(): ?string { return $this->relationship; }
    public function setRelationship(?string $relationship): static { $this->relationship = $relationship; return $this; }

    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $phone): static { $this->phone = $phone; return $this; }

    public function getPersonNumber(): ?string { return $this->personNumber; }
    public function setPersonNumber(?string $personNumber): static { $this->personNumber = $personNumber; return $this; }

    public function getInitialDate(): ?\DateTimeInterface { return $this->initialDate; }
    public function setInitialDate(\DateTimeInterface $initialDate): static { $this->initialDate = $initialDate; return $this; }

    public function getFinalDate(): ?\DateTimeInterface { return $this->finalDate; }
    public function setFinalDate(?\DateTimeInterface $finalDate): static { $this->finalDate = $finalDate; return $this; }
}
