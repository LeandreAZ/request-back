<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\NotExposed;
use App\Enum\RiddleDifficulty;
use App\Enum\RiddleType;
use App\Repository\RiddleRepository;
use App\State\CurrentRiddleProvider;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: RiddleRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_RIDDLE_ORDER', columns: ['hunt_id', 'riddle_order'])]
#[ApiResource(
    operations: [
        new NotExposed(),
        new Get(
            uriTemplate: '/hunts/{huntId}/riddle',
            uriVariables: ['huntId' => new Link(toProperty: 'hunt', fromClass: Hunt::class)],
            security: "is_granted('ROLE_USER')",
            provider: CurrentRiddleProvider::class,
        ),
    ],
    normalizationContext: ['groups' => ['riddle:read']],
)]
#[ORM\UniqueConstraint(name: 'UNIQ_RIDDLE_ORDER', columns: ['hunt_id', 'riddle_order'])]
#[UniqueEntity(fields: ['hunt', 'riddleOrder'], message: 'Cet ordre est déjà utilisé par une autre énigme de cette chasse.', errorPath: 'riddleOrder')]
class Riddle
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['riddle:read'])]
    private ?int $id = null;

    #[ORM\Column(enumType: RiddleType::class)]
    #[Groups(['riddle:read'])]
    private ?RiddleType $type = null;

    #[ORM\Column(length: 50)]
    #[Groups(['riddle:read'])]
    #[Assert\NotBlank(message: 'Le titre de l\'énigme est obligatoire.')]
    #[Assert\Length(max: 50)]
    private ?string $title = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['riddle:read'])]
    private ?string $locationImage = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['riddle:read'])]
    private ?string $locationText = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $solution = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $qrCode = null;

    #[ORM\Column]
    #[Groups(['riddle:read'])]
    #[Assert\NotNull(message: 'L\'ordre est obligatoire.')]
    #[Assert\Positive(message: 'L\'ordre doit être supérieur à 0.')]
    private ?int $riddleOrder = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 9, scale: 6, nullable: true)]
    private ?string $longitude = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 9, scale: 6, nullable: true)]
    private ?string $latitude = null;

    #[ORM\Column]
    #[Groups(['riddle:read'])]
    private ?int $malus = null;

    #[ORM\Column(enumType: RiddleDifficulty::class)]
    #[Groups(['riddle:read'])]
    private ?RiddleDifficulty $difficulty = null;

    #[ORM\ManyToOne(inversedBy: 'riddles')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['riddle:read'])]
    private ?Hunt $hunt = null;

    /**
     * @var Collection<int, Choice>
     */
    #[ORM\OneToMany(targetEntity: Choice::class, mappedBy: 'riddleId', orphanRemoval: true)]
    #[Groups(['riddle:read'])]
    private Collection $choices;

    /**
     * @var Collection<int, Play>
     */
    #[ORM\OneToMany(targetEntity: Play::class, mappedBy: 'riddle', orphanRemoval: true)]
    private Collection $plays;

    public function __construct()
    {
        $this->choices = new ArrayCollection();
        $this->plays = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): ?RiddleType
    {
        return $this->type;
    }

    public function setType(RiddleType $type): static
    {
        $this->type = $type;

        if (!$type->hasPenalty()) {
            $this->malus = 0;
        }

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getLocationImage(): ?string
    {
        return $this->locationImage;
    }

    public function setLocationImage(?string $locationImage): static
    {
        $this->locationImage = $locationImage;

        return $this;
    }

    public function getLocationText(): ?string
    {
        return $this->locationText;
    }

    public function setLocationText(?string $locationText): static
    {
        $this->locationText = $locationText;

        return $this;
    }

    public function getSolution(): ?string
    {
        return $this->solution;
    }

    public function setSolution(?string $solution): static
    {
        $this->solution = $solution;

        return $this;
    }

    public function getQrCode(): ?string
    {
        return $this->qrCode;
    }

    public function setQrCode(?string $qrCode): static
    {
        $this->qrCode = $qrCode;

        return $this;
    }

    public function getRiddleOrder(): ?int
    {
        return $this->riddleOrder;
    }

    public function setRiddleOrder(int $riddleOrder): static
    {
        $this->riddleOrder = $riddleOrder;

        return $this;
    }

    #[Groups(['riddle:read'])]
    #[SerializedName('hasPenalty')]
    public function hasPenalty(): bool
    {
        return $this->getType()?->hasPenalty() ?? true;
    }

    public function getLongitude(): ?string
    {
        return $this->longitude;
    }

    public function setLongitude(?string $longitude): static
    {
        $this->longitude = $longitude;

        return $this;
    }

    public function getLatitude(): ?string
    {
        return $this->latitude;
    }

    public function setLatitude(?string $latitude): static
    {
        $this->latitude = $latitude;

        return $this;
    }

    public function getMalus(): ?int
    {
        return $this->malus;
    }

    public function setMalus(int $malus): static
    {
        $this->malus = $this->hasPenalty() ? $malus : 0;

        return $this;
    }

    public function getDifficulty(): ?RiddleDifficulty
    {
        return $this->difficulty;
    }

    public function setDifficulty(RiddleDifficulty $difficulty): static
    {
        $this->difficulty = $difficulty;

        return $this;
    }

    public function getHunt(): ?Hunt
    {
        return $this->hunt;
    }

    public function setHunt(?Hunt $hunt): static
    {
        $this->hunt = $hunt;

        return $this;
    }

    /**
     * @return Collection<int, Choice>
     */
    public function getChoices(): Collection
    {
        return $this->choices;
    }

    public function addChoice(Choice $choice): static
    {
        if (!$this->choices->contains($choice)) {
            $this->choices->add($choice);
            $choice->setRiddleId($this);
        }

        return $this;
    }

    public function removeChoice(Choice $choice): static
    {
        if ($this->choices->removeElement($choice)) {
            // set the owning side to null (unless already changed)
            if ($choice->getRiddleId() === $this) {
                $choice->setRiddleId(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Play>
     */
    public function getPlays(): Collection
    {
        return $this->plays;
    }

    public function addPlay(Play $play): static
    {
        if (!$this->plays->contains($play)) {
            $this->plays->add($play);
            $play->setRiddle($this);
        }

        return $this;
    }

    public function removePlay(Play $play): static
    {
        if ($this->plays->removeElement($play)) {
            // set the owning side to null (unless already changed)
            if ($play->getRiddle() === $this) {
                $play->setRiddle(null);
            }
        }

        return $this;
    }

    public function __toString(): string
    {
        return \sprintf('%s n°%d : %s', $this->hunt?->getLabel(), $this->riddleOrder, $this->title);
    }
}
