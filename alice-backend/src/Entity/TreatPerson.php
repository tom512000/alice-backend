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

#[ORM\Entity(repositoryClass: TreatPersonRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(),
        new Put(),
        new Patch(),
        new Delete()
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

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Groups(['treatperson:read', 'treatperson:write'])]
    private ?\DateTimeInterface $initialDate = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    #[Groups(['treatperson:read', 'treatperson:write'])]
    private ?\DateTimeInterface $finalDate = null;

    #[ORM\Column(length: 100)]
    #[Groups(['treatperson:read', 'treatperson:write'])]
    private ?string $lastName = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['treatperson:read', 'treatperson:write'])]
    private ?string $personNumber = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getInitialDate(): ?\DateTimeInterface
    {
        return $this->initialDate;
    }

    public function setInitialDate(\DateTimeInterface $initialDate): static
    {
        $this->initialDate = $initialDate;
        return $this;
    }

    public function getFinalDate(): ?\DateTimeInterface
    {
        return $this->finalDate;
    }

    public function setFinalDate(?\DateTimeInterface $finalDate): static
    {
        $this->finalDate = $finalDate;
        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;
        return $this;
    }

    public function getPersonNumber(): ?string
    {
        return $this->personNumber;
    }

    public function setPersonNumber(?string $personNumber): static
    {
        $this->personNumber = $personNumber;
        return $this;
    }
}
