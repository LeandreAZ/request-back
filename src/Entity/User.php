<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\UserRepository;
use App\State\MeProvider;
use App\State\UserPasswordHasherProcessor;
use App\Validator\StrongPassword;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
#[UniqueEntity(fields: ['email'], message: 'Cet email est déjà utilisé.')]
#[ApiResource(
    operations: [
        new Get(),
        new Get(
            uriTemplate: '/me',
            normalizationContext: ['groups' => ['user:read', 'me:read']],
            security: "is_granted('ROLE_USER')",
            provider: MeProvider::class,
        ),
        new Patch(
            uriTemplate: '/me',
            normalizationContext: ['groups' => ['user:read', 'me:read']],
            denormalizationContext: ['groups' => ['user:write']],
            security: "is_granted('ROLE_USER')",
            read: true,
            provider: MeProvider::class,
            processor: UserPasswordHasherProcessor::class,
        ),
        new Post(
            denormalizationContext: ['groups' => ['user:write', 'user:create']],
            validationContext: ['groups' => ['Default', 'user:create']],
            processor: UserPasswordHasherProcessor::class,
        ),
    ],
    normalizationContext: ['groups' => ['user:read']],
)]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['user:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\Email(message: 'L\'email n\'est pas valide.')]
    #[Assert\Length(max: 180)]
    #[Groups(['me:read', 'user:create', 'user:write'])]
    #[Assert\NotBlank(message: 'L\'adresse e-mail est obligatoire.')]
    private ?string $email = null;

    #[Groups(['user:write'])]
    #[Assert\NotBlank(groups: ['user:create'])]
    #[StrongPassword]
    private ?string $plainPassword = null;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column]
    private array $roles = ['ROLE_USER'];

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 50)]
    #[Groups(['user:read', 'user:write'])]
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    #[Assert\Length(max: 50)]
    private ?string $lastName = null;

    #[ORM\Column(length: 255)]
    #[Groups(['user:read', 'user:write'])]
    #[Assert\NotBlank(message: 'Le prénom est obligatoire.')]
    #[Assert\Length(max: 255)]
    private ?string $firstName = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['user:read', 'user:write'])]
    private ?string $image = null;

    #[ORM\Column]
    #[Groups(['me:read'])]
    private ?\DateTimeImmutable $createdAt;

    /**
     * @var Collection<int, Participate>
     */
    #[ORM\OneToMany(targetEntity: Participate::class, mappedBy: 'participant', orphanRemoval: true)]
    private Collection $participations;

    /**
     * @var Collection<int, Play>
     */
    #[ORM\OneToMany(targetEntity: Play::class, mappedBy: 'participant', orphanRemoval: true)]
    private Collection $plays;

    /**
     * @var Collection<int, Belong>
     */
    #[ORM\OneToMany(targetEntity: Belong::class, mappedBy: 'participant', orphanRemoval: true)]
    private Collection $belongs;

    /**
     * @var Collection<int, Team>
     */
    #[ORM\OneToMany(targetEntity: Team::class, mappedBy: 'founder')]
    private Collection $foundedTeams;

    /**
     * @var Collection<int, Crew>
     */
    #[ORM\OneToMany(targetEntity: Crew::class, mappedBy: 'founder')]
    private Collection $foundedCrews;

    /**
     * @var Collection<int, Join>
     */
    #[ORM\OneToMany(targetEntity: Join::class, mappedBy: 'participant', orphanRemoval: true)]
    private Collection $joins;

    public function __construct()
    {
        $this->participations = new ArrayCollection();
        $this->plays = new ArrayCollection();
        $this->belongs = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->foundedTeams = new ArrayCollection();
        $this->foundedCrews = new ArrayCollection();
        $this->joins = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    public function __toString(): string
    {
        return trim($this->firstName.' '.$this->lastName);
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    public function setPlainPassword(?string $plainPassword): static
    {
        $this->plainPassword = $plainPassword;

        return $this;
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * Adds a role to the stored roles, unless it is already there (getRoles() always adds ROLE_USER, so it cannot be used to check).
     * Tells whether something changed.
     */
    public function addRole(string $role): bool
    {
        if (\in_array($role, $this->roles, true)) {
            return false;
        }
        $this->roles[] = $role;

        return true;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Ensure the session doesn't contain actual password hashes by CRC32C-hashing them, as supported since Symfony 7.3.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0".self::class."\0password"] = hash('crc32c', $this->password);

        return $data;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
        $this->plainPassword = null;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;

        return $this;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;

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

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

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
            $participation->setParticipant($this);
        }

        return $this;
    }

    public function removeParticipation(Participate $participation): static
    {
        if ($this->participations->removeElement($participation)) {
            // set the owning side to null (unless already changed)
            if ($participation->getParticipant() === $this) {
                $participation->setParticipant(null);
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
            $play->setParticipant($this);
        }

        return $this;
    }

    public function removePlay(Play $play): static
    {
        if ($this->plays->removeElement($play)) {
            // set the owning side to null (unless already changed)
            if ($play->getParticipant() === $this) {
                $play->setParticipant(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Belong>
     */
    public function getBelongs(): Collection
    {
        return $this->belongs;
    }

    public function addBelong(Belong $belong): static
    {
        if (!$this->belongs->contains($belong)) {
            $this->belongs->add($belong);
            $belong->setParticipant($this);
        }

        return $this;
    }

    public function removeBelong(Belong $belong): static
    {
        if ($this->belongs->removeElement($belong)) {
            // set the owning side to null (unless already changed)
            if ($belong->getParticipant() === $this) {
                $belong->setParticipant(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Team>
     */
    public function getFoundedTeams(): Collection
    {
        return $this->foundedTeams;
    }

    public function addFoundedTeam(Team $foundedTeam): static
    {
        if (!$this->foundedTeams->contains($foundedTeam)) {
            $this->foundedTeams->add($foundedTeam);
            $foundedTeam->setFounder($this);
        }

        return $this;
    }

    public function removeFoundedTeam(Team $foundedTeam): static
    {
        if ($this->foundedTeams->removeElement($foundedTeam)) {
            // set the owning side to null (unless already changed)
            if ($foundedTeam->getFounder() === $this) {
                $foundedTeam->setFounder(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Crew>
     */
    public function getFoundedCrews(): Collection
    {
        return $this->foundedCrews;
    }

    public function addFoundedCrew(Crew $foundedCrew): static
    {
        if (!$this->foundedCrews->contains($foundedCrew)) {
            $this->foundedCrews->add($foundedCrew);
            $foundedCrew->setFounder($this);
        }

        return $this;
    }

    public function removeFoundedCrew(Crew $foundedCrew): static
    {
        if ($this->foundedCrews->removeElement($foundedCrew)) {
            // set the owning side to null (unless already changed)
            if ($foundedCrew->getFounder() === $this) {
                $foundedCrew->setFounder(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Join>
     */
    public function getJoins(): Collection
    {
        return $this->joins;
    }

    public function addJoin(Join $join): static
    {
        if (!$this->joins->contains($join)) {
            $this->joins->add($join);
            $join->setParticipant($this);
        }

        return $this;
    }

    public function removeJoin(Join $join): static
    {
        if ($this->joins->removeElement($join)) {
            // set the owning side to null (unless already changed)
            if ($join->getParticipant() === $this) {
                $join->setParticipant(null);
            }
        }

        return $this;
    }
}
