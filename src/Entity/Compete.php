<?php

namespace App\Entity;

use App\Repository\CompeteRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CompeteRepository::class)]
class Compete
{
    #[ORM\Id]
    #[ORM\ManyToOne(inversedBy: 'competes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Crew $crew = null;

    #[ORM\Id]
    #[ORM\ManyToOne(inversedBy: 'competes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Hunt $hunt = null;

    #[ORM\Column(options: ['default' => 0])]
    private ?int $crewScore = 0;

    public function getCrew(): ?Crew
    {
        return $this->crew;
    }

    public function setCrew(?Crew $crew): static
    {
        $this->crew = $crew;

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

    public function getCrewScore(): ?int
    {
        return $this->crewScore;
    }

    public function setCrewScore(int $crewScore): static
    {
        $this->crewScore = $crewScore;

        return $this;
    }
}
