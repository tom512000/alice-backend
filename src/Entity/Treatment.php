<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Repository\TreatmentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: TreatmentRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Put(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Patch(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Delete(security: 'is_granted("ROLE_ADMIN")')
    ],
    normalizationContext: ['groups' => ['treatment:read']],
    denormalizationContext: ['groups' => ['treatment:write']]
)]
class Treatment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['treatment:read', 'prescription:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Groups(['treatment:read', 'treatment:write', 'prescription:read'])]
    private ?string $name = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['treatment:read', 'treatment:write', 'prescription:read'])]
    private ?int $numberOfIntakes = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['treatment:read', 'treatment:write', 'prescription:read'])]
    private ?string $posology = null;

    #[ORM\ManyToMany(targetEntity: Medicine::class, inversedBy: 'treatments')]
    #[Groups(['treatment:read', 'treatment:write', 'prescription:read'])]
    private Collection $medicines;

    #[ORM\ManyToMany(targetEntity: Pathology::class, inversedBy: 'treatments')]
    #[Groups(['treatment:read', 'treatment:write'])]
    private Collection $pathologies;

    #[ORM\ManyToMany(targetEntity: Prescription::class, mappedBy: 'treatments')]
    #[Groups(['treatment:read'])]
    private Collection $prescriptions;

    #[ORM\OneToMany(targetEntity: Take::class, mappedBy: 'treatment', cascade: ['persist', 'remove'])]
    #[Groups(['treatment:read'])]
    private Collection $takes;

    public function __construct()
    {
        $this->medicines = new ArrayCollection();
        $this->pathologies = new ArrayCollection();
        $this->prescriptions = new ArrayCollection();
        $this->takes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    public function getNumberOfIntakes(): ?int
    {
        return $this->numberOfIntakes;
    }

    public function setNumberOfIntakes(?int $numberOfIntakes): static
    {
        $this->numberOfIntakes = $numberOfIntakes;
        return $this;
    }

    public function getPosology(): ?string
    {
        return $this->posology;
    }

    public function setPosology(?string $posology): static
    {
        $this->posology = $posology;
        return $this;
    }

    public function getMedicines(): Collection
    {
        return $this->medicines;
    }

    public function addMedicine(Medicine $medicine): static
    {
        if (!$this->medicines->contains($medicine)) {
            $this->medicines->add($medicine);
        }
        return $this;
    }

    public function removeMedicine(Medicine $medicine): static
    {
        $this->medicines->removeElement($medicine);
        return $this;
    }

    public function getPathologies(): Collection
    {
        return $this->pathologies;
    }

    public function addPathology(Pathology $pathology): static
    {
        if (!$this->pathologies->contains($pathology)) {
            $this->pathologies->add($pathology);
        }
        return $this;
    }

    public function removePathology(Pathology $pathology): static
    {
        $this->pathologies->removeElement($pathology);
        return $this;
    }

    public function getPrescriptions(): Collection
    {
        return $this->prescriptions;
    }

    public function addPrescription(Prescription $prescription): static
    {
        if (!$this->prescriptions->contains($prescription)) {
            $this->prescriptions->add($prescription);
            $prescription->addTreatment($this);
        }
        return $this;
    }

    public function removePrescription(Prescription $prescription): static
    {
        if ($this->prescriptions->removeElement($prescription)) {
            $prescription->removeTreatment($this);
        }
        return $this;
    }

    public function getTakes(): Collection
    {
        return $this->takes;
    }

    public function addTake(Take $take): static
    {
        if (!$this->takes->contains($take)) {
            $this->takes->add($take);
            $take->setTreatment($this);
        }
        return $this;
    }

    public function removeTake(Take $take): static
    {
        if ($this->takes->removeElement($take)) {
            if ($take->getTreatment() === $this) {
                $take->setTreatment(null);
            }
        }
        return $this;
    }
}
