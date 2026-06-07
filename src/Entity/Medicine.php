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
use App\Repository\MedicineRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MedicineRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(security: 'is_granted("ROLE_ADMIN")'),
        new Put(security: 'is_granted("ROLE_ADMIN")'),
        new Patch(security: 'is_granted("ROLE_ADMIN")'),
        new Delete(security: 'is_granted("ROLE_ADMIN")'),
    ],
    normalizationContext: ['groups' => ['medicine:read']],
    denormalizationContext: ['groups' => ['medicine:write']]
)]
#[ApiFilter(SearchFilter::class, properties: [
    'name' => 'ipartial',
    'dci' => 'ipartial',
    'pharmaceuticalForm' => 'ipartial',
    'cisCode' => 'exact',
])]
#[ApiFilter(OrderFilter::class, properties: ['name', 'dci'])]
class Medicine
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['medicine:read', 'treatment:read', 'prescription:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['medicine:read', 'medicine:write', 'treatment:read', 'prescription:read'])]
    #[Assert\NotBlank(message: 'Le nom du médicament est obligatoire')]
    private ?string $name = null;

    #[ORM\Column(length: 15, unique: true, nullable: true)]
    #[Groups(['medicine:read', 'medicine:write'])]
    private ?string $cisCode = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['medicine:read', 'medicine:write', 'treatment:read', 'prescription:read'])]
    private ?string $dci = null;

    #[ORM\Column(length: 150, nullable: true)]
    #[Groups(['medicine:read', 'medicine:write', 'treatment:read'])]
    private ?string $pharmaceuticalForm = null;

    #[ORM\Column(length: 150, nullable: true)]
    #[Groups(['medicine:read', 'medicine:write', 'treatment:read'])]
    private ?string $routeOfAdministration = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['medicine:read', 'medicine:write', 'treatment:read', 'prescription:read'])]
    private ?string $dosage = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['medicine:read', 'medicine:write'])]
    private ?string $marketingStatus = null;

    #[ORM\ManyToMany(targetEntity: Treatment::class, mappedBy: 'medicines')]
    private Collection $treatments;

    public function __construct()
    {
        $this->treatments = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getName(): ?string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }

    public function getCisCode(): ?string { return $this->cisCode; }
    public function setCisCode(?string $cisCode): static { $this->cisCode = $cisCode; return $this; }

    public function getDci(): ?string { return $this->dci; }
    public function setDci(?string $dci): static { $this->dci = $dci; return $this; }

    public function getPharmaceuticalForm(): ?string { return $this->pharmaceuticalForm; }
    public function setPharmaceuticalForm(?string $pharmaceuticalForm): static { $this->pharmaceuticalForm = $pharmaceuticalForm; return $this; }

    public function getRouteOfAdministration(): ?string { return $this->routeOfAdministration; }
    public function setRouteOfAdministration(?string $routeOfAdministration): static { $this->routeOfAdministration = $routeOfAdministration; return $this; }

    public function getDosage(): ?string { return $this->dosage; }
    public function setDosage(?string $dosage): static { $this->dosage = $dosage; return $this; }

    public function getMarketingStatus(): ?string { return $this->marketingStatus; }
    public function setMarketingStatus(?string $marketingStatus): static { $this->marketingStatus = $marketingStatus; return $this; }

    public function getTreatments(): Collection { return $this->treatments; }
    public function addTreatment(Treatment $treatment): static
    {
        if (!$this->treatments->contains($treatment)) {
            $this->treatments->add($treatment);
            $treatment->addMedicine($this);
        }
        return $this;
    }
    public function removeTreatment(Treatment $treatment): static
    {
        if ($this->treatments->removeElement($treatment)) {
            $treatment->removeMedicine($this);
        }
        return $this;
    }
}
