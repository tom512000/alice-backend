<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Repository\PatientRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: PatientRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(),
        new Put(),
        new Patch(),
        new Delete()
    ],
    normalizationContext: ['groups' => ['patient:read']],
    denormalizationContext: ['groups' => ['patient:write']]
)]
class Patient
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['patient:read', 'consultation:read', 'stay:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Groups(['patient:read', 'patient:write', 'consultation:read', 'stay:read'])]
    private ?string $lastname = null;

    #[ORM\Column(length: 100)]
    #[Groups(['patient:read', 'patient:write', 'consultation:read', 'stay:read'])]
    private ?string $firstname = null;

    #[ORM\Column(length: 10, nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    private ?string $gender = null;

    #[ORM\Column(length: 150, nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    private ?string $email = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    private ?string $city = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    private ?string $adress = null;

    #[ORM\Column(length: 6, nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    private ?string $postalCode = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    private ?string $phoneNumber = null;

    #[ORM\OneToMany(targetEntity: Consultation::class, mappedBy: 'patient', cascade: ['persist', 'remove'])]
    #[Groups(['patient:read'])]
    private Collection $consultations;

    #[ORM\OneToMany(targetEntity: Stay::class, mappedBy: 'patient', cascade: ['persist', 'remove'])]
    #[Groups(['patient:read'])]
    private Collection $stays;

    #[ORM\ManyToMany(targetEntity: Allergy::class, inversedBy: 'patients')]
    #[Groups(['patient:read', 'patient:write'])]
    private Collection $allergies;

    public function __construct()
    {
        $this->consultations = new ArrayCollection();
        $this->stays = new ArrayCollection();
        $this->allergies = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLastname(): ?string
    {
        return $this->lastname;
    }

    public function setLastname(string $lastname): static
    {
        $this->lastname = $lastname;
        return $this;
    }

    public function getFirstname(): ?string
    {
        return $this->firstname;
    }

    public function setFirstname(string $firstname): static
    {
        $this->firstname = $firstname;
        return $this;
    }

    public function getGender(): ?string
    {
        return $this->gender;
    }

    public function setGender(?string $gender): static
    {
        $this->gender = $gender;
        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email;
        return $this;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function setCity(?string $city): static
    {
        $this->city = $city;
        return $this;
    }

    public function getAdress(): ?string
    {
        return $this->adress;
    }

    public function setAdress(?string $adress): static
    {
        $this->adress = $adress;
        return $this;
    }

    public function getPostalCode(): ?string
    {
        return $this->postalCode;
    }

    public function setPostalCode(?string $postalCode): static
    {
        $this->postalCode = $postalCode;
        return $this;
    }

    public function getPhoneNumber(): ?string
    {
        return $this->phoneNumber;
    }

    public function setPhoneNumber(?string $phoneNumber): static
    {
        $this->phoneNumber = $phoneNumber;
        return $this;
    }

    public function getConsultations(): Collection
    {
        return $this->consultations;
    }

    public function addConsultation(Consultation $consultation): static
    {
        if (!$this->consultations->contains($consultation)) {
            $this->consultations->add($consultation);
            $consultation->setPatient($this);
        }
        return $this;
    }

    public function removeConsultation(Consultation $consultation): static
    {
        if ($this->consultations->removeElement($consultation)) {
            if ($consultation->getPatient() === $this) {
                $consultation->setPatient(null);
            }
        }
        return $this;
    }

    public function getStays(): Collection
    {
        return $this->stays;
    }

    public function addStay(Stay $stay): static
    {
        if (!$this->stays->contains($stay)) {
            $this->stays->add($stay);
            $stay->setPatient($this);
        }
        return $this;
    }

    public function removeStay(Stay $stay): static
    {
        if ($this->stays->removeElement($stay)) {
            if ($stay->getPatient() === $this) {
                $stay->setPatient(null);
            }
        }
        return $this;
    }

    public function getAllergies(): Collection
    {
        return $this->allergies;
    }

    public function addAllergy(Allergy $allergy): static
    {
        if (!$this->allergies->contains($allergy)) {
            $this->allergies->add($allergy);
        }
        return $this;
    }

    public function removeAllergy(Allergy $allergy): static
    {
        $this->allergies->removeElement($allergy);
        return $this;
    }
}
