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
use App\Repository\RoomRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Chambre positionnée sur le plan visuel d'un service (bloc). La position/taille
 * (positionX/Y, width, height) est éditée en glisser-déposer par l'admin côté frontend.
 */
#[ORM\Entity(repositoryClass: RoomRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
        new Post(security: 'is_granted("ROLE_ADMIN")'),
        new Put(security: 'is_granted("ROLE_ADMIN")'),
        new Patch(security: 'is_granted("ROLE_ADMIN")'),
        new Delete(security: 'is_granted("ROLE_ADMIN")'),
    ],
    normalizationContext: ['groups' => ['room:read']],
    denormalizationContext: ['groups' => ['room:write']]
)]
#[ApiFilter(SearchFilter::class, properties: ['service' => 'exact'])]
class Room
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['room:read', 'bed:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Groups(['room:read', 'room:write', 'bed:read'])]
    #[Assert\NotBlank(message: 'Le nom de la chambre est obligatoire')]
    private ?string $name = null;

    #[ORM\ManyToOne(targetEntity: Service::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['room:read', 'room:write'])]
    #[Assert\NotNull(message: 'Le service est obligatoire')]
    private ?Service $service = null;

    #[ORM\Column]
    #[Groups(['room:read', 'room:write'])]
    private int $positionX = 0;

    #[ORM\Column]
    #[Groups(['room:read', 'room:write'])]
    private int $positionY = 0;

    #[ORM\Column]
    #[Groups(['room:read', 'room:write'])]
    private int $width = 160;

    #[ORM\Column]
    #[Groups(['room:read', 'room:write'])]
    private int $height = 110;

    #[ORM\OneToMany(targetEntity: Bed::class, mappedBy: 'room', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $beds;

    public function __construct()
    {
        $this->beds = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getName(): ?string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }

    public function getService(): ?Service { return $this->service; }
    public function setService(?Service $service): static { $this->service = $service; return $this; }

    public function getPositionX(): int { return $this->positionX; }
    public function setPositionX(int $positionX): static { $this->positionX = $positionX; return $this; }

    public function getPositionY(): int { return $this->positionY; }
    public function setPositionY(int $positionY): static { $this->positionY = $positionY; return $this; }

    public function getWidth(): int { return $this->width; }
    public function setWidth(int $width): static { $this->width = $width; return $this; }

    public function getHeight(): int { return $this->height; }
    public function setHeight(int $height): static { $this->height = $height; return $this; }

    public function getBeds(): Collection { return $this->beds; }
    public function addBed(Bed $bed): static
    {
        if (!$this->beds->contains($bed)) {
            $this->beds->add($bed);
            $bed->setRoom($this);
        }
        return $this;
    }
    public function removeBed(Bed $bed): static
    {
        if ($this->beds->removeElement($bed) && $bed->getRoom() === $this) {
            $bed->setRoom(null);
        }
        return $this;
    }
}
