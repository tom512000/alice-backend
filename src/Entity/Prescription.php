<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Repository\PrescriptionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PrescriptionRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Put(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Patch(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Delete(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
    ],
    normalizationContext: ['groups' => ['prescription:read']],
    denormalizationContext: ['groups' => ['prescription:write']]
)]
class Prescription
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['prescription:read', 'consultation:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Groups(['prescription:read', 'prescription:write'])]
    private ?string $description = null;

    #[ORM\ManyToOne(targetEntity: Consultation::class, inversedBy: 'prescriptions')]
    #[Groups(['prescription:read', 'prescription:write'])]
    #[Assert\NotNull(message: 'La consultation est obligatoire')]
    private ?Consultation $consultation = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'prescriptions')]
    #[Groups(['prescription:read', 'prescription:write'])]
    #[Assert\NotNull(message: 'Le médecin prescripteur est obligatoire')]
    private ?User $user = null;

    #[ORM\ManyToMany(targetEntity: Treatment::class, inversedBy: 'prescriptions')]
    #[Groups(['prescription:read', 'prescription:write'])]
    private Collection $treatments;

    public function __construct()
    {
        $this->treatments = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

<<<<<<< HEAD
    public function getNumber(): ?string { return $this->number; }
    public function setNumber(?string $number): static { $this->number = $number; return $this; }

    public function getConsultation(): ?Consultation { return $this->consultation; }
    public function setConsultation(?Consultation $consultation): static { $this->consultation = $consultation; return $this; }
=======
    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;
        return $this;
    }
>>>>>>> 23a7d29dd2bdf74f3bd4c98c9dff45ecc030813c

    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $user): static { $this->user = $user; return $this; }

    public function getTreatments(): Collection { return $this->treatments; }
    public function addTreatment(Treatment $treatment): static
    {
        if (!$this->treatments->contains($treatment)) {
            $this->treatments->add($treatment);
        }
        return $this;
    }
    public function removeTreatment(Treatment $treatment): static
    {
        $this->treatments->removeElement($treatment);
        return $this;
    }
}
