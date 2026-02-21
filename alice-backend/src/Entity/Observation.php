<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Repository\ObservationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: ObservationRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(),
        new Put(),
        new Patch(),
        new Delete()
    ],
    normalizationContext: ['groups' => ['observation:read']],
    denormalizationContext: ['groups' => ['observation:write']]
)]
class Observation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['observation:read', 'stay:read'])]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['observation:read', 'observation:write', 'stay:read'])]
    private ?\DateTimeInterface $observationDate = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups(['observation:read', 'observation:write', 'stay:read'])]
    private ?string $note = null;

    #[ORM\ManyToOne(targetEntity: Stay::class, inversedBy: 'observations')]
    #[Groups(['observation:read', 'observation:write'])]
    private ?Stay $stay = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'observations')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['observation:read', 'observation:write'])]
    private ?User $user = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getObservationDate(): ?\DateTimeInterface
    {
        return $this->observationDate;
    }

    public function setObservationDate(\DateTimeInterface $observationDate): static
    {
        $this->observationDate = $observationDate;
        return $this;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(string $note): static
    {
        $this->note = $note;
        return $this;
    }

    public function getStay(): ?Stay
    {
        return $this->stay;
    }

    public function setStay(?Stay $stay): static
    {
        $this->stay = $stay;
        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;
        return $this;
    }
}
