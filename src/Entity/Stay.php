<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\DateFilter;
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
use App\Controller\StayDischargeSummaryController;
use App\Repository\StayRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: StayRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Get(
            uriTemplate: '/stays/{id}/discharge-summary',
            controller: StayDischargeSummaryController::class,
            read: true,
            output: false,
        ),
        new Post(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_NURSE") or is_granted("ROLE_ADMIN")'),
        new Put(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_NURSE") or is_granted("ROLE_ADMIN")'),
        new Patch(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_NURSE") or is_granted("ROLE_ADMIN")'),
        new Delete(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
    ],
    normalizationContext: ['groups' => ['stay:read']],
    denormalizationContext: ['groups' => ['stay:write']]
)]
#[ApiFilter(DateFilter::class, properties: ['startDate', 'endDate'])]
#[ApiFilter(OrderFilter::class, properties: ['startDate', 'endDate'])]
#[ApiFilter(SearchFilter::class, properties: [
    'patient.lastname' => 'ipartial',
    'service.serviceName' => 'exact',
    'room' => 'ipartial',
])]
class Stay
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['stay:read', 'bed:read'])]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Groups(['stay:read', 'stay:write', 'bed:read'])]
    #[Assert\NotNull(message: 'La date de début est obligatoire')]
    private ?\DateTimeInterface $startDate = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    #[Groups(['stay:read', 'stay:write', 'bed:read'])]
    private ?\DateTimeInterface $endDate = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['stay:read', 'stay:write'])]
    private ?string $room = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['stay:read', 'stay:write'])]
    private ?string $observation = null;

    #[ORM\ManyToOne(targetEntity: Patient::class, inversedBy: 'stays')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['stay:read', 'stay:write', 'bed:read'])]
    #[Assert\NotNull(message: 'Le patient est obligatoire')]
    private ?Patient $patient = null;

    #[ORM\ManyToOne(targetEntity: Service::class, inversedBy: 'stays')]
    #[Groups(['stay:read', 'stay:write'])]
    private ?Service $service = null;

    #[ORM\ManyToOne(targetEntity: Bed::class, inversedBy: 'stays')]
    #[Groups(['stay:read', 'stay:write'])]
    private ?Bed $bed = null;

    #[ORM\OneToMany(targetEntity: Observation::class, mappedBy: 'stay', cascade: ['persist', 'remove'])]
    #[Groups(['stay:read'])]
    private Collection $observations;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['stay:read'])]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['stay:read'])]
    private ?\DateTimeInterface $updatedAt = null;

    public function __construct()
    {
        $this->observations = new ArrayCollection();
    }

    #[ORM\PrePersist]
    public function initTimestamps(): void
    {
        $this->createdAt = new \DateTime();
        $this->updatedAt = new \DateTime();
    }

    #[ORM\PreUpdate]
    public function updateTimestamp(): void
    {
        $this->updatedAt = new \DateTime();
    }

    public function getId(): ?int { return $this->id; }

    public function getStartDate(): ?\DateTimeInterface { return $this->startDate; }
    public function setStartDate(\DateTimeInterface $startDate): static { $this->startDate = $startDate; return $this; }

    public function getEndDate(): ?\DateTimeInterface { return $this->endDate; }
    public function setEndDate(?\DateTimeInterface $endDate): static { $this->endDate = $endDate; return $this; }

    public function getRoom(): ?string { return $this->room; }
    public function setRoom(?string $room): static { $this->room = $room; return $this; }

    public function getObservation(): ?string { return $this->observation; }
    public function setObservation(?string $observation): static { $this->observation = $observation; return $this; }

    public function getPatient(): ?Patient { return $this->patient; }
    public function setPatient(?Patient $patient): static { $this->patient = $patient; return $this; }

    public function getService(): ?Service { return $this->service; }
    public function setService(?Service $service): static { $this->service = $service; return $this; }

    public function getBed(): ?Bed { return $this->bed; }
    public function setBed(?Bed $bed): static { $this->bed = $bed; return $this; }

    public function getObservations(): Collection { return $this->observations; }
    public function addObservation(Observation $observation): static
    {
        if (!$this->observations->contains($observation)) {
            $this->observations->add($observation);
            $observation->setStay($this);
        }
        return $this;
    }
    public function removeObservation(Observation $observation): static
    {
        if ($this->observations->removeElement($observation) && $observation->getStay() === $this) {
            $observation->setStay(null);
        }
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeInterface { return $this->updatedAt; }
}
