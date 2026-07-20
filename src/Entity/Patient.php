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
use App\Controller\PatientFhirController;
use App\Repository\PatientRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PatientRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Get(
            uriTemplate: '/patients/{id}/fhir',
            controller: PatientFhirController::class,
            read: true,
            output: false,
        ),
        new Post(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Put(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Patch(security: 'is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Delete(security: 'is_granted("ROLE_ADMIN")'),
    ],
    normalizationContext: ['groups' => ['patient:read']],
    denormalizationContext: ['groups' => ['patient:write']]
)]
#[ApiFilter(SearchFilter::class, properties: [
    'lastname' => 'ipartial',
    'firstname' => 'ipartial',
    'nss' => 'exact',
    'bloodType' => 'exact',
])]
#[ApiFilter(OrderFilter::class, properties: ['lastname', 'firstname', 'birthdate', 'createdAt'])]
#[ApiFilter(DateFilter::class, properties: ['birthdate'])]
class Patient
{
    public const IDENTITY_PROVISIONAL = 'provisional';
    public const IDENTITY_RETRIEVED = 'retrieved';
    public const IDENTITY_VALIDATED = 'validated';
    public const IDENTITY_QUALIFIED = 'qualified';
    public const IDENTITY_DOUBTFUL = 'doubtful';
    public const IDENTITY_STATUSES = [
        self::IDENTITY_PROVISIONAL,
        self::IDENTITY_RETRIEVED,
        self::IDENTITY_VALIDATED,
        self::IDENTITY_QUALIFIED,
        self::IDENTITY_DOUBTFUL,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['patient:read', 'consultation:read', 'stay:read', 'appointment:read', 'medical_exam:read',
              'diagnosis:read', 'vital_sign:read', 'surgical_operation:read', 'medical_history:read', 'bed:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Groups(['patient:read', 'patient:write', 'consultation:read', 'stay:read', 'appointment:read',
              'medical_exam:read', 'diagnosis:read', 'vital_sign:read', 'surgical_operation:read', 'bed:read', 'prescription:read'])]
    #[Assert\NotBlank(message: 'Le nom est obligatoire')]
    private ?string $lastname = null;

    #[ORM\Column(length: 100)]
    #[Groups(['patient:read', 'patient:write', 'consultation:read', 'stay:read', 'appointment:read',
              'medical_exam:read', 'diagnosis:read', 'vital_sign:read', 'surgical_operation:read', 'bed:read', 'prescription:read'])]
    #[Assert\NotBlank(message: 'Le prénom est obligatoire')]
    private ?string $firstname = null;

    #[ORM\Column(length: 10, nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    #[Assert\Choice(choices: ['M', 'F', 'O'], message: 'Genre invalide (M, F ou O)')]
    private ?string $gender = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    private ?\DateTimeInterface $birthdate = null;

    #[ORM\Column(length: 13, unique: true, nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    #[Assert\Regex(pattern: '/^\d{13}$/', message: 'Le NSS doit contenir exactement 13 chiffres')]
    private ?string $nss = null;

    // --- Identité Nationale de Santé (INS) & identitovigilance ---

    /** Matricule INS (NIR ou NIA) : 15 chiffres. */
    #[ORM\Column(length: 15, nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    #[Assert\Regex(pattern: '/^\d{15}$/', message: 'Le matricule INS doit contenir exactement 15 chiffres')]
    private ?string $insMatricule = null;

    /** OID de l'autorité d'affectation (ex. 1.2.250.1.213.1.4.8 pour le NIR). */
    #[ORM\Column(length: 40, nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    private ?string $insOid = null;

    /** Code INSEE de la commune (ou pays) de naissance — trait d'identité INS. */
    #[ORM\Column(length: 5, nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    private ?string $birthPlaceCode = null;

    /**
     * Statut d'identité (identitovigilance) :
     * provisional (provisoire), retrieved (récupérée via INSi), validated (validée),
     * qualified (qualifiée : identité INS vérifiée + pièce d'identité), doubtful (douteuse/fictive).
     */
    #[ORM\Column(length: 15)]
    #[Groups(['patient:read', 'patient:write'])]
    #[Assert\Choice(choices: self::IDENTITY_STATUSES, message: 'Statut d\'identité invalide')]
    private string $identityStatus = self::IDENTITY_PROVISIONAL;

    #[ORM\Column(length: 5, nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    #[Assert\Choice(choices: ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], message: 'Groupe sanguin invalide')]
    private ?string $bloodType = null;

    #[ORM\Column(length: 150, nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    #[Assert\Email(message: 'Adresse email invalide')]
    private ?string $email = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    private ?string $street = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    private ?string $city = null;

    #[ORM\Column(length: 10, nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    #[Assert\Regex(pattern: '/^\d{5}$/', message: 'Code postal invalide')]
    private ?string $postalCode = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    private ?string $phoneNumber = null;

    #[ORM\Column(length: 150, nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    private ?string $emergencyContactName = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    private ?string $emergencyContactPhone = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['patient:read', 'patient:write'])]
    private ?User $treatingDoctor = null;

    #[ORM\OneToMany(targetEntity: Consultation::class, mappedBy: 'patient', cascade: ['persist', 'remove'])]
    #[Groups(['patient:read'])]
    private Collection $consultations;

    #[ORM\OneToMany(targetEntity: Stay::class, mappedBy: 'patient', cascade: ['persist', 'remove'])]
    #[Groups(['patient:read'])]
    private Collection $stays;

    #[ORM\OneToMany(targetEntity: Appointment::class, mappedBy: 'patient', cascade: ['persist', 'remove'])]
    #[Groups(['patient:read'])]
    private Collection $appointments;

    #[ORM\OneToMany(targetEntity: MedicalExam::class, mappedBy: 'patient', cascade: ['persist', 'remove'])]
    #[Groups(['patient:read'])]
    private Collection $medicalExams;

    #[ORM\ManyToMany(targetEntity: Allergy::class, inversedBy: 'patients')]
    #[Groups(['patient:read', 'patient:write'])]
    private Collection $allergies;

    #[ORM\OneToMany(targetEntity: Consent::class, mappedBy: 'patient', cascade: ['persist', 'remove'])]
    #[Groups(['patient:read'])]
    private Collection $consents;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['patient:read'])]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['patient:read'])]
    private ?\DateTimeInterface $updatedAt = null;

    public function __construct()
    {
        $this->consultations = new ArrayCollection();
        $this->stays = new ArrayCollection();
        $this->appointments = new ArrayCollection();
        $this->medicalExams = new ArrayCollection();
        $this->allergies = new ArrayCollection();
        $this->consents = new ArrayCollection();
    }

    public function getConsents(): Collection { return $this->consents; }
    public function addConsent(Consent $consent): static
    {
        if (!$this->consents->contains($consent)) {
            $this->consents->add($consent);
            $consent->setPatient($this);
        }
        return $this;
    }
    public function removeConsent(Consent $consent): static
    {
        if ($this->consents->removeElement($consent) && $consent->getPatient() === $this) {
            $consent->setPatient(null);
        }
        return $this;
    }

    #[ORM\PrePersist]
    public function initTimestamps(): void
    {
        $this->createdAt = new \DateTime();
        $this->updatedAt = new \DateTime();
    }

    #[ORM\PreUpdate]
    public function updateTimestamp(): void { $this->updatedAt = new \DateTime(); }

    public function getId(): ?int { return $this->id; }

    public function getLastname(): ?string { return $this->lastname; }
    public function setLastname(string $lastname): static { $this->lastname = $lastname; return $this; }

    public function getFirstname(): ?string { return $this->firstname; }
    public function setFirstname(string $firstname): static { $this->firstname = $firstname; return $this; }

    public function getGender(): ?string { return $this->gender; }
    public function setGender(?string $gender): static { $this->gender = $gender; return $this; }

    public function getBirthdate(): ?\DateTimeInterface { return $this->birthdate; }
    public function setBirthdate(?\DateTimeInterface $birthdate): static { $this->birthdate = $birthdate; return $this; }

    public function getNss(): ?string { return $this->nss; }
    public function setNss(?string $nss): static { $this->nss = $nss; return $this; }

    public function getInsMatricule(): ?string { return $this->insMatricule; }
    public function setInsMatricule(?string $insMatricule): static { $this->insMatricule = $insMatricule; return $this; }

    public function getInsOid(): ?string { return $this->insOid; }
    public function setInsOid(?string $insOid): static { $this->insOid = $insOid; return $this; }

    public function getBirthPlaceCode(): ?string { return $this->birthPlaceCode; }
    public function setBirthPlaceCode(?string $birthPlaceCode): static { $this->birthPlaceCode = $birthPlaceCode; return $this; }

    public function getIdentityStatus(): string { return $this->identityStatus; }
    public function setIdentityStatus(string $identityStatus): static { $this->identityStatus = $identityStatus; return $this; }

    public function getBloodType(): ?string { return $this->bloodType; }
    public function setBloodType(?string $bloodType): static { $this->bloodType = $bloodType; return $this; }

    public function getEmail(): ?string { return $this->email; }
    public function setEmail(?string $email): static { $this->email = $email; return $this; }

    public function getStreet(): ?string { return $this->street; }
    public function setStreet(?string $street): static { $this->street = $street; return $this; }

    public function getCity(): ?string { return $this->city; }
    public function setCity(?string $city): static { $this->city = $city; return $this; }

    public function getPostalCode(): ?string { return $this->postalCode; }
    public function setPostalCode(?string $postalCode): static { $this->postalCode = $postalCode; return $this; }

    public function getPhoneNumber(): ?string { return $this->phoneNumber; }
    public function setPhoneNumber(?string $phoneNumber): static { $this->phoneNumber = $phoneNumber; return $this; }

    public function getEmergencyContactName(): ?string { return $this->emergencyContactName; }
    public function setEmergencyContactName(?string $name): static { $this->emergencyContactName = $name; return $this; }

    public function getEmergencyContactPhone(): ?string { return $this->emergencyContactPhone; }
    public function setEmergencyContactPhone(?string $phone): static { $this->emergencyContactPhone = $phone; return $this; }

    public function getTreatingDoctor(): ?User { return $this->treatingDoctor; }
    public function setTreatingDoctor(?User $treatingDoctor): static { $this->treatingDoctor = $treatingDoctor; return $this; }

    public function getConsultations(): Collection { return $this->consultations; }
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
        if ($this->consultations->removeElement($consultation) && $consultation->getPatient() === $this) {
            $consultation->setPatient(null);
        }
        return $this;
    }

    public function getStays(): Collection { return $this->stays; }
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
        if ($this->stays->removeElement($stay) && $stay->getPatient() === $this) {
            $stay->setPatient(null);
        }
        return $this;
    }

    public function getAppointments(): Collection { return $this->appointments; }
    public function addAppointment(Appointment $appointment): static
    {
        if (!$this->appointments->contains($appointment)) {
            $this->appointments->add($appointment);
            $appointment->setPatient($this);
        }
        return $this;
    }
    public function removeAppointment(Appointment $appointment): static
    {
        if ($this->appointments->removeElement($appointment) && $appointment->getPatient() === $this) {
            $appointment->setPatient(null);
        }
        return $this;
    }

    public function getMedicalExams(): Collection { return $this->medicalExams; }
    public function addMedicalExam(MedicalExam $medicalExam): static
    {
        if (!$this->medicalExams->contains($medicalExam)) {
            $this->medicalExams->add($medicalExam);
            $medicalExam->setPatient($this);
        }
        return $this;
    }
    public function removeMedicalExam(MedicalExam $medicalExam): static
    {
        if ($this->medicalExams->removeElement($medicalExam) && $medicalExam->getPatient() === $this) {
            $medicalExam->setPatient(null);
        }
        return $this;
    }

    public function getAllergies(): Collection { return $this->allergies; }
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

    public function getCreatedAt(): ?\DateTimeInterface { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeInterface { return $this->updatedAt; }
}
