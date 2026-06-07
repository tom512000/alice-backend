<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Metadata\ApiFilter;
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
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ObservationRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(security: 'is_granted("ROLE_NURSE") or is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Put(security: 'is_granted("ROLE_NURSE") or is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Patch(security: 'is_granted("ROLE_NURSE") or is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Delete(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
    ],
    normalizationContext: ['groups' => ['observation:read']],
    denormalizationContext: ['groups' => ['observation:write']]
)]
#[ApiFilter(DateFilter::class, properties: ['observationDate'])]
#[ApiFilter(OrderFilter::class, properties: ['observationDate'])]
class Observation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['observation:read', 'stay:read'])]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['observation:read', 'observation:write', 'stay:read'])]
    #[Assert\NotNull(message: 'La date d\'observation est obligatoire')]
    private ?\DateTimeInterface $observationDate = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups(['observation:read', 'observation:write', 'stay:read'])]
    #[Assert\NotBlank(message: 'La note est obligatoire')]
    private ?string $note = null;

    #[ORM\ManyToOne(targetEntity: Stay::class, inversedBy: 'observations')]
    #[Groups(['observation:read', 'observation:write'])]
    private ?Stay $stay = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'observations')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['observation:read', 'observation:write'])]
    #[Assert\NotNull(message: 'L\'auteur est obligatoire')]
    private ?User $user = null;

    public function getId(): ?int { return $this->id; }

    public function getObservationDate(): ?\DateTimeInterface { return $this->observationDate; }
    public function setObservationDate(\DateTimeInterface $observationDate): static { $this->observationDate = $observationDate; return $this; }

    public function getNote(): ?string { return $this->note; }
    public function setNote(string $note): static { $this->note = $note; return $this; }

    public function getStay(): ?Stay { return $this->stay; }
    public function setStay(?Stay $stay): static { $this->stay = $stay; return $this; }

    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $user): static { $this->user = $user; return $this; }
}
