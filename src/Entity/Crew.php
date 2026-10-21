<?php

namespace App\Entity;

use App\Repository\CrewRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

#[ORM\Entity(repositoryClass: CrewRepository::class)]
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
}
