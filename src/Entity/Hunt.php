<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Enum\HuntDifficulty;
use App\Repository\HuntRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: HuntRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
    ],
    normalizationContext: ['groups' => ['hunt:read']],
)]
class Hunt implements PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['hunt:read', 'my-participation:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Groups(['hunt:read', 'my-participation:read'])]
    #[Assert\NotBlank(message: 'Le titre de la chasse est obligatoire.')]
    #[Assert\Length(max: 50)]
    private ?string $label = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['hunt:read'])]
    #[Assert\Length(max: 255)]
    private ?string $description = null;

    #[ORM\Column(enumType: HuntDifficulty::class)]
    #[Groups(['hunt:read'])]
    private HuntDifficulty $difficulty;

    #[ORM\Column(nullable: false)]
    #[Groups(['hunt:read'])]
    #[Assert\NotNull(message: 'La durée de la chasse est obligatoire.')]
    #[Assert\Positive(message: 'La durée doit être supérieure à 0.')]
    private ?int $duration = null;

    #[ORM\Column]
    #[Groups(['hunt:read'])]
    #[Assert\NotNull(message: 'La date de début est obligatoire.')]
    private ?\DateTimeImmutable $dateStart = null;

    #[ORM\Column]
    #[Groups(['hunt:read'])]
    #[Assert\NotNull(message: 'La date de fin est obligatoire.')]
    #[Assert\GreaterThan(propertyPath: 'dateStart', message: 'La date de fin doit être postérieure à la date de début.')]
    private ?\DateTimeImmutable $dateEnd = null;

    #[ORM\Column]
    #[Groups(['hunt:read'])]
    private ?bool $available = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['hunt:read'])]
    private ?string $image = null;

    #[ORM\ManyToOne(inversedBy: 'hunts')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['hunt:read'])]
    private ?Team $team = null;

    /**
     * @var Collection<int, Riddle>
     */
    #[ORM\OneToMany(targetEntity: Riddle::class, mappedBy: 'hunt', orphanRemoval: true)]
    private Collection $riddles;

    /**
     * @var Collection<int, Participate>
     */
    #[ORM\OneToMany(targetEntity: Participate::class, mappedBy: 'hunt', orphanRemoval: true)]
    private Collection $participations;

    #[ORM\Column]
    #[Groups(['hunt:read'])]
    private ?bool $isIndividual = null;

    #[ORM\Column]
    #[Assert\GreaterThan(value: 0, message: 'Le nombre de participants doit être strictement supérieur à 0.')]
    #[Groups(['hunt:read'])]
    private ?int $nbMaxParticipants = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $password = null;

    /**
     * @var Collection<int, Compete>
     */
    #[ORM\OneToMany(targetEntity: Compete::class, mappedBy: 'hunt', orphanRemoval: true)]
    private Collection $competes;

    public function __construct()
    {
        $this->riddles = new ArrayCollection();
        $this->participations = new ArrayCollection();
        $this->competes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getDifficulty(): HuntDifficulty
    {
        return $this->difficulty;
    }

    public function setDifficulty(HuntDifficulty $difficulty): static
    {
        $this->difficulty = $difficulty;

        return $this;
    }

    public function getDuration(): ?int
    {
        return $this->duration;
    }

    public function setDuration(?int $duration): static
    {
        $this->duration = $duration;

        return $this;
    }

    public function getDateStart(): ?\DateTimeImmutable
    {
        return $this->dateStart;
    }

    public function setDateStart(\DateTimeImmutable $dateStart): static
    {
        $this->dateStart = $dateStart;

        return $this;
    }

    public function getDateEnd(): ?\DateTimeImmutable
    {
        return $this->dateEnd;
    }

    public function setDateEnd(\DateTimeImmutable $dateEnd): static
    {
        $this->dateEnd = $dateEnd;

        return $this;
    }

    public function isAvailable(): ?bool
    {
        return $this->available;
    }

    public function setAvailable(bool $available): static
    {
        $this->available = $available;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
    {
        $this->image = $image;

        return $this;
    }

    public function getTeam(): ?Team
    {
        return $this->team;
    }

    public function setTeam(?Team $team): static
    {
        $this->team = $team;

        return $this;
    }

    /**
     * @return Collection<int, Riddle>
     */
    public function getRiddles(): Collection
    {
        return $this->riddles;
    }

    #[Groups(['hunt:read', 'my-participation:read'])]
    public function getRiddleCount(): int
    {
        return $this->riddles->count();
    }

    public function addRiddle(Riddle $riddle): static
    {
        if (!$this->riddles->contains($riddle)) {
            $this->riddles->add($riddle);
            $riddle->setHunt($this);
        }

        return $this;
    }

    public function removeRiddle(Riddle $riddle): static
    {
        if ($this->riddles->removeElement($riddle)) {
            // set the owning side to null (unless already changed)
            if ($riddle->getHunt() === $this) {
                $riddle->setHunt(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Participate>
     */
    public function getParticipations(): Collection
    {
        return $this->participations;
    }

    public function addParticipation(Participate $participation): static
    {
        if (!$this->participations->contains($participation)) {
            $this->participations->add($participation);
            $participation->setHunt($this);
        }

        return $this;
    }

    public function removeParticipation(Participate $participation): static
    {
        if ($this->participations->removeElement($participation)) {
            // set the owning side to null (unless already changed)
            if ($participation->getHunt() === $this) {
                $participation->setHunt(null);
            }
        }

        return $this;
    }

    public function __toString(): string
    {
        return (string) $this->label;
    }

    public function getIsIndividual(): ?bool
    {
        return $this->isIndividual;
    }

    public function setIsIndividual(bool $isIndividual): static
    {
        $this->isIndividual = $isIndividual;

        return $this;
    }

    public function getNbMaxParticipants(): ?int
    {
        return $this->nbMaxParticipants;
    }

    public function setNbMaxParticipants(int $nbMaxParticipants): static
    {
        $this->nbMaxParticipants = $nbMaxParticipants;

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(?string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * A hunt is private when it has an access code.
     */
    #[Groups(['hunt:read'])]
    #[SerializedName('isPrivate')]
    public function isPrivate(): bool
    {
        return null !== $this->password;
    }

    /**
     * @return Collection<int, Compete>
     */
    public function getCompetes(): Collection
    {
        return $this->competes;
    }

    public function addCompete(Compete $compete): static
    {
        if (!$this->competes->contains($compete)) {
            $this->competes->add($compete);
            $compete->setHunt($this);
        }

        return $this;
    }

    public function removeCompete(Compete $compete): static
    {
        if ($this->competes->removeElement($compete)) {
            // set the owning side to null (unless already changed)
            if ($compete->getHunt() === $this) {
                $compete->setHunt(null);
            }
        }

        return $this;
    }
}
