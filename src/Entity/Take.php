<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Repository\TakeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: TakeRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(security: 'is_granted("ROLE_NURSE") or is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Put(security: 'is_granted("ROLE_NURSE") or is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Patch(security: 'is_granted("ROLE_NURSE") or is_granted("ROLE_DOCTOR") or is_granted("ROLE_ADMIN")'),
        new Delete(security: 'is_granted("ROLE_ADMIN")')
    ],
    normalizationContext: ['groups' => ['take:read']],
    denormalizationContext: ['groups' => ['take:write']]
)]
class Take
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['take:read'])]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['take:read', 'take:write'])]
    private ?\DateTimeInterface $datetime = null;

    #[ORM\ManyToOne(targetEntity: Treatment::class, inversedBy: 'takes')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['take:read', 'take:write'])]
    private ?Treatment $treatment = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDatetime(): ?\DateTimeInterface
    {
        return $this->datetime;
    }

    public function setDatetime(\DateTimeInterface $datetime): static
    {
        $this->datetime = $datetime;
        return $this;
    }

    public function getTreatment(): ?Treatment
    {
        return $this->treatment;
    }

    public function setTreatment(?Treatment $treatment): static
    {
        $this->treatment = $treatment;
        return $this;
    }
}
