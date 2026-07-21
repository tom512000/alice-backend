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
use App\Repository\UserRepository;
use App\State\UserPasswordHasherProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\HasLifecycleCallbacks]
#[ApiResource(
    operations: [
        new GetCollection(security: 'is_granted("ROLE_ADMIN") or is_granted("ROLE_DOCTOR")'),
        new Get(security: 'is_granted("ROLE_ADMIN") or object == user'),
        new Post(
            security: 'is_granted("ROLE_ADMIN")',
            processor: UserPasswordHasherProcessor::class
        ),
        new Put(
            security: 'is_granted("ROLE_ADMIN")',
            processor: UserPasswordHasherProcessor::class
        ),
        new Patch(
            security: 'is_granted("ROLE_ADMIN")',
            processor: UserPasswordHasherProcessor::class
        ),
        new Delete(security: 'is_granted("ROLE_ADMIN")'),
    ],
    normalizationContext: ['groups' => ['user:read']],
    denormalizationContext: ['groups' => ['user:write']]
)]
#[ApiFilter(SearchFilter::class, properties: [
    'lastname' => 'ipartial',
    'firstname' => 'ipartial',
    'login' => 'ipartial',
    'specialty.name' => 'exact',
    'service.serviceName' => 'exact',
])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['user:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Groups(['user:read', 'user:write'])]
    #[Assert\NotBlank(message: 'Le login est obligatoire')]
    #[Assert\Length(min: 3, max: 180)]
    private ?string $login = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Groups(['user:read', 'user:write'])]
    #[Assert\Email(message: 'Adresse email invalide')]
    private ?string $email = null;

    #[ORM\Column]
    #[Groups(['user:read', 'user:write'])]
    private array $roles = [];

    #[ORM\Column]
    private ?string $password = null;

    #[Groups(['user:write'])]
    #[Assert\Length(min: 12, minMessage: 'Le mot de passe doit faire au moins 12 caractères')]
    #[Assert\Regex(
        pattern: '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^\w\s]).+$/',
        message: 'Le mot de passe doit contenir au moins une minuscule, une majuscule, un chiffre et un caractère spécial'
    )]
    private ?string $plainPassword = null;

    /** Secret TOTP (Base32). Jamais exposé par l'API. */
    #[ORM\Column(length: 64, nullable: true)]
    private ?string $totpSecret = null;

    /** Indique si la double authentification est activée pour ce compte. */
    #[ORM\Column]
    #[Groups(['user:read'])]
    private bool $totpEnabled = false;

    #[ORM\Column(length: 100)]
    #[Groups(['user:read', 'user:write', 'prescription:read'])]
    #[Assert\NotBlank(message: 'Le nom est obligatoire')]
    private ?string $lastname = null;

    #[ORM\Column(length: 100)]
    #[Groups(['user:read', 'user:write', 'prescription:read'])]
    #[Assert\NotBlank(message: 'Le prénom est obligatoire')]
    private ?string $firstname = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    #[Groups(['user:read', 'user:write'])]
    private ?\DateTimeInterface $birthdate = null;

    #[ORM\Column(length: 10, nullable: true)]
    #[Groups(['user:read', 'user:write'])]
    #[Assert\Choice(choices: ['M', 'F', 'O'], message: 'Genre invalide (M, F ou O)')]
    private ?string $gender = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['user:read', 'user:write'])]
    private ?string $number = null;

    #[ORM\Column(length: 30, nullable: true)]
    #[Groups(['user:read', 'user:write'])]
    #[Assert\Length(max: 30, maxMessage: 'Le téléphone ne peut dépasser 30 caractères')]
    private ?string $phone = null;

    #[ORM\ManyToOne(targetEntity: Specialty::class, inversedBy: 'users')]
    #[Groups(['user:read', 'user:write'])]
    private ?Specialty $specialty = null;

    #[ORM\ManyToOne(targetEntity: Service::class, inversedBy: 'users')]
    #[Groups(['user:read', 'user:write'])]
    private ?Service $service = null;

    #[ORM\OneToMany(targetEntity: Observation::class, mappedBy: 'user', cascade: ['persist', 'remove'])]
    #[Groups(['user:read'])]
    private Collection $observations;

    #[ORM\OneToMany(targetEntity: Consultation::class, mappedBy: 'user', cascade: ['persist', 'remove'])]
    #[Groups(['user:read'])]
    private Collection $consultations;

    #[ORM\OneToMany(targetEntity: Prescription::class, mappedBy: 'user', cascade: ['persist', 'remove'])]
    #[Groups(['user:read'])]
    private Collection $prescriptions;

    #[ORM\OneToMany(targetEntity: Holiday::class, mappedBy: 'user', cascade: ['persist', 'remove'])]
    #[Groups(['user:read'])]
    private Collection $holidays;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['user:read'])]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['user:read'])]
    private ?\DateTimeInterface $updatedAt = null;

    public function __construct()
    {
        $this->observations = new ArrayCollection();
        $this->consultations = new ArrayCollection();
        $this->prescriptions = new ArrayCollection();
        $this->holidays = new ArrayCollection();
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

    public function getLogin(): ?string { return $this->login; }
    public function setLogin(string $login): static { $this->login = $login; return $this; }

    public function getEmail(): ?string { return $this->email; }
    public function setEmail(?string $email): static { $this->email = $email; return $this; }

    public function getUserIdentifier(): string { return (string) $this->login; }

    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';
        return array_unique($roles);
    }
    public function setRoles(array $roles): static { $this->roles = $roles; return $this; }

    public function getPassword(): ?string { return $this->password; }
    public function setPassword(string $password): static { $this->password = $password; return $this; }

    public function getPlainPassword(): ?string { return $this->plainPassword; }
    public function setPlainPassword(?string $plainPassword): static { $this->plainPassword = $plainPassword; return $this; }

    public function eraseCredentials(): void { $this->plainPassword = null; }

    public function getTotpSecret(): ?string { return $this->totpSecret; }
    public function setTotpSecret(?string $totpSecret): static { $this->totpSecret = $totpSecret; return $this; }

    public function isTotpEnabled(): bool { return $this->totpEnabled; }
    public function setTotpEnabled(bool $totpEnabled): static { $this->totpEnabled = $totpEnabled; return $this; }

    public function getLastname(): ?string { return $this->lastname; }
    public function setLastname(string $lastname): static { $this->lastname = $lastname; return $this; }

    public function getFirstname(): ?string { return $this->firstname; }
    public function setFirstname(string $firstname): static { $this->firstname = $firstname; return $this; }

    public function getBirthdate(): ?\DateTimeInterface { return $this->birthdate; }
    public function setBirthdate(?\DateTimeInterface $birthdate): static { $this->birthdate = $birthdate; return $this; }

    public function getGender(): ?string { return $this->gender; }
    public function setGender(?string $gender): static { $this->gender = $gender; return $this; }

    public function getNumber(): ?string { return $this->number; }
    public function setNumber(?string $number): static { $this->number = $number; return $this; }

    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $phone): static { $this->phone = $phone; return $this; }

    public function getSpecialty(): ?Specialty { return $this->specialty; }
    public function setSpecialty(?Specialty $specialty): static { $this->specialty = $specialty; return $this; }

    public function getService(): ?Service { return $this->service; }
    public function setService(?Service $service): static { $this->service = $service; return $this; }

    public function getObservations(): Collection { return $this->observations; }
    public function addObservation(Observation $observation): static
    {
        if (!$this->observations->contains($observation)) {
            $this->observations->add($observation);
            $observation->setUser($this);
        }
        return $this;
    }
    public function removeObservation(Observation $observation): static
    {
        if ($this->observations->removeElement($observation) && $observation->getUser() === $this) {
            $observation->setUser(null);
        }
        return $this;
    }

    public function getConsultations(): Collection { return $this->consultations; }
    public function addConsultation(Consultation $consultation): static
    {
        if (!$this->consultations->contains($consultation)) {
            $this->consultations->add($consultation);
            $consultation->setUser($this);
        }
        return $this;
    }
    public function removeConsultation(Consultation $consultation): static
    {
        if ($this->consultations->removeElement($consultation) && $consultation->getUser() === $this) {
            $consultation->setUser(null);
        }
        return $this;
    }

    public function getPrescriptions(): Collection { return $this->prescriptions; }
    public function addPrescription(Prescription $prescription): static
    {
        if (!$this->prescriptions->contains($prescription)) {
            $this->prescriptions->add($prescription);
            $prescription->setUser($this);
        }
        return $this;
    }
    public function removePrescription(Prescription $prescription): static
    {
        if ($this->prescriptions->removeElement($prescription) && $prescription->getUser() === $this) {
            $prescription->setUser(null);
        }
        return $this;
    }

    public function getHolidays(): Collection { return $this->holidays; }
    public function addHoliday(Holiday $holiday): static
    {
        if (!$this->holidays->contains($holiday)) {
            $this->holidays->add($holiday);
            $holiday->setUser($this);
        }
        return $this;
    }
    public function removeHoliday(Holiday $holiday): static
    {
        if ($this->holidays->removeElement($holiday) && $holiday->getUser() === $this) {
            $holiday->setUser(null);
        }
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeInterface { return $this->updatedAt; }
}
