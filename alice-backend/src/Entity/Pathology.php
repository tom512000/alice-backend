<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Repository\PathologyRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: PathologyRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(),
        new Put(),
        new Patch(),
        new Delete()
    ],
    normalizationContext: ['groups' => ['pathology:read']],
    denormalizationContext: ['groups' => ['pathology:write']]
)]
class Pathology
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['pathology:read', 'treatment:read'])]
    private ?int $id = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['pathology:read', 'pathology:write'])]
    private ?int $chronicPerDay = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['pathology:read', 'pathology:write'])]
    private ?int $durationBetweenTakes = null;

    #[ORM\ManyToMany(targetEntity: Treatment::class, mappedBy: 'pathologies')]
    #[Groups(['pathology:read'])]
    private Collection $treatments;

    public function __construct()
    {
        $this->treatments = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getChronicPerDay(): ?int
    {
        return $this->chronicPerDay;
    }

    public function setChronicPerDay(?int $chronicPerDay): static
    {
        $this->chronicPerDay = $chronicPerDay;
        return $this;
    }

    public function getDurationBetweenTakes(): ?int
    {
        return $this->durationBetweenTakes;
    }

    public function setDurationBetweenTakes(?int $durationBetweenTakes): static
    {
        $this->durationBetweenTakes = $durationBetweenTakes;
        return $this;
    }

    public function getTreatments(): Collection
    {
        return $this->treatments;
    }

    public function addTreatment(Treatment $treatment): static
    {
        if (!$this->treatments->contains($treatment)) {
            $this->treatments->add($treatment);
            $treatment->addPathology($this);
        }
        return $this;
    }

    public function removeTreatment(Treatment $treatment): static
    {
        if ($this->treatments->removeElement($treatment)) {
            $treatment->removePathology($this);
        }
        return $this;
    }
}
