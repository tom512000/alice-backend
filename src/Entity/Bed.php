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
use App\Repository\BedRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Lit d'une chambre. Le statut (libre / réservé / occupé) n'est pas stocké : il est
 * dérivé des Stay liés (source de vérité unique), voir getStatus()/getCurrentStay().
 * Réserver/occuper un lit = créer un Stay pointant sur ce lit ; le libérer = renseigner
 * sa date de fin — déjà géré par le module Hospitalisations (Stay), aucune duplication.
 */
#[ORM\Entity(repositoryClass: BedRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(security: 'is_granted("ROLE_ADMIN")'),
        new Put(security: 'is_granted("ROLE_ADMIN")'),
        new Patch(security: 'is_granted("ROLE_ADMIN")'),
        new Delete(security: 'is_granted("ROLE_ADMIN")'),
    ],
    normalizationContext: ['groups' => ['bed:read']],
    denormalizationContext: ['groups' => ['bed:write']]
)]
#[ApiFilter(SearchFilter::class, properties: ['room' => 'exact', 'room.service' => 'exact'])]
class Bed
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['bed:read', 'room:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 30)]
    #[Groups(['bed:read', 'bed:write', 'room:read'])]
    #[Assert\NotBlank(message: 'Le nom du lit est obligatoire')]
    private ?string $label = null;

    #[ORM\ManyToOne(targetEntity: Room::class, inversedBy: 'beds')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['bed:read', 'bed:write'])]
    #[Assert\NotNull(message: 'La chambre est obligatoire')]
    private ?Room $room = null;

    #[ORM\OneToMany(targetEntity: Stay::class, mappedBy: 'bed')]
    private Collection $stays;

    public function __construct()
    {
        $this->stays = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getLabel(): ?string { return $this->label; }
    public function setLabel(string $label): static { $this->label = $label; return $this; }

    public function getRoom(): ?Room { return $this->room; }
    public function setRoom(?Room $room): static { $this->room = $room; return $this; }

    public function getStays(): Collection { return $this->stays; }

    #[Groups(['bed:read'])]
    public function getStatus(): string
    {
        $today = new \DateTime('today');
        $hasReserved = false;
        foreach ($this->stays as $stay) {
            if ($stay->getEndDate() !== null && $stay->getEndDate() <= $today) {
                continue;
            }
            if ($stay->getStartDate() <= $today) {
                return 'occupied';
            }
            $hasReserved = true;
        }
        return $hasReserved ? 'reserved' : 'free';
    }

    /** Séjour actif, ou à défaut le plus proche à venir : pour affichage (patient, dates) sur le plan. */
    #[Groups(['bed:read'])]
    public function getCurrentStay(): ?Stay
    {
        $today = new \DateTime('today');
        $best = null;
        foreach ($this->stays as $stay) {
            if ($stay->getEndDate() !== null && $stay->getEndDate() <= $today) {
                continue;
            }
            if ($best === null || $stay->getStartDate() < $best->getStartDate()) {
                $best = $stay;
            }
        }
        return $best;
    }
}
