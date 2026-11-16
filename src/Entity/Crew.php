<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Dto\CreateCrewInput;
use App\Dto\CrewLeaderboardEntry;
use App\Dto\CrewView;
use App\Dto\JoinCrewInput;
use App\Dto\TransferFounderInput;
use App\Dto\UpdateCrewInput;
use App\Repository\CrewRepository;
use App\State\CreateCrewProcessor;
use App\State\CrewLeaderboardProvider;
use App\State\HuntCrewsProvider;
use App\State\JoinCrewProcessor;
use App\State\LeaveCrewProcessor;
use App\State\MyCrewProvider;
use App\State\RemoveCrewMemberProcessor;
use App\State\TransferFounderProcessor;
use App\State\UpdateCrewProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

#[ORM\Entity(repositoryClass: CrewRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(
            uriTemplate: '/hunts/{huntId}/crews',
            uriVariables: ['huntId' => new Link(fromClass: Hunt::class)],
            paginationEnabled: false,
            security: "is_granted('ROLE_USER')",
            output: CrewView::class,
            provider: HuntCrewsProvider::class,
        ),
        new Post(
            uriTemplate: '/hunts/{huntId}/crews',
            uriVariables: ['huntId' => new Link(fromClass: Hunt::class)],
            security: "is_granted('ROLE_USER')",
            input: CreateCrewInput::class,
            output: CrewView::class,
            read: false,
            processor: CreateCrewProcessor::class,
        ),
        new Get(
            uriTemplate: '/hunts/{huntId}/crew',
            uriVariables: ['huntId' => new Link(fromClass: Hunt::class)],
            security: "is_granted('ROLE_USER')",
            output: CrewView::class,
            provider: MyCrewProvider::class,
        ),
        new Post(
            uriTemplate: '/hunts/{huntId}/crews/{crewId}/members',
            uriVariables: [
                'huntId' => new Link(fromClass: Hunt::class),
                'crewId' => new Link(fromClass: Crew::class),
            ],
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: JoinCrewInput::class,
            output: CrewView::class,
            read: false,
            processor: JoinCrewProcessor::class,
        ),
        new Delete(
            uriTemplate: '/hunts/{huntId}/crew',
            uriVariables: ['huntId' => new Link(fromClass: Hunt::class)],
            security: "is_granted('ROLE_USER')",
            read: false,
            processor: LeaveCrewProcessor::class,
        ),
        new Patch(
            uriTemplate: '/hunts/{huntId}/crew',
            uriVariables: ['huntId' => new Link(fromClass: Hunt::class)],
            security: "is_granted('ROLE_USER')",
            input: UpdateCrewInput::class,
            output: CrewView::class,
            read: false,
            processor: UpdateCrewProcessor::class,
        ),
        new Delete(
            uriTemplate: '/hunts/{huntId}/crew/members/{userId}',
            uriVariables: [
                'huntId' => new Link(fromClass: Hunt::class),
                'userId' => new Link(fromClass: User::class),
            ],
            security: "is_granted('ROLE_USER')",
            read: false,
            processor: RemoveCrewMemberProcessor::class,
        ),
        new Post(
            uriTemplate: '/hunts/{huntId}/crew/founder',
            uriVariables: ['huntId' => new Link(fromClass: Hunt::class)],
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: TransferFounderInput::class,
            output: CrewView::class,
            read: false,
            processor: TransferFounderProcessor::class,
        ),
        new GetCollection(
            uriTemplate: '/hunts/{huntId}/crews/leaderboard',
            uriVariables: ['huntId' => new Link(fromClass: Hunt::class)],
            paginationEnabled: false,
            normalizationContext: ['groups' => ['crew-leaderboard:read']],
            output: CrewLeaderboardEntry::class,
            provider: CrewLeaderboardProvider::class,
        ),
    ],
    normalizationContext: ['groups' => ['crew:read']],
)]
class Crew implements PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    private ?string $label = null;

    #[ORM\Column(length: 255)]
    private ?string $password = null;

    #[ORM\ManyToOne(inversedBy: 'foundedCrews')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $founder = null;

    /**
     * @var Collection<int, Join>
     */
    #[ORM\OneToMany(targetEntity: Join::class, mappedBy: 'crew', orphanRemoval: true)]
    private Collection $joins;

    /**
     * @var Collection<int, Compete>
     */
    #[ORM\OneToMany(targetEntity: Compete::class, mappedBy: 'crew', orphanRemoval: true)]
    private Collection $competes;

    public function __construct()
    {
        $this->joins = new ArrayCollection();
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

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function getFounder(): ?User
    {
        return $this->founder;
    }

    public function setFounder(?User $founder): static
    {
        $this->founder = $founder;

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
            $join->setCrew($this);
        }

        return $this;
    }

    public function removeJoin(Join $join): static
    {
        if ($this->joins->removeElement($join)) {
            // set the owning side to null (unless already changed)
            if ($join->getCrew() === $this) {
                $join->setCrew(null);
            }
        }

        return $this;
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
            $compete->setCrew($this);
        }

        return $this;
    }

    public function removeCompete(Compete $compete): static
    {
        if ($this->competes->removeElement($compete)) {
            // set the owning side to null (unless already changed)
            if ($compete->getCrew() === $this) {
                $compete->setCrew(null);
            }
        }

        return $this;
    }

    /**
     * renvoie la chasse jouée par l'équipe (une équipe de joueurs ne participe qu'à une chasse).
     */
    public function getHunt(): ?Hunt
    {
        $compete = $this->competes->first();

        return false === $compete ? null : $compete->getHunt();
    }

    /**
     * renvoie les membres de l'équipe.
     *
     * @return list<User>
     */
    public function getMembers(): array
    {
        return $this->joins
            ->map(fn (Join $join) => $join->getParticipant())
            ->filter(fn (?User $user) => null !== $user)
            ->getValues();
    }

    public function __toString(): string
    {
        return (string) $this->label;
    }
}
