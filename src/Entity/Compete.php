<?php

namespace App\Entity;

use App\Repository\CompeteRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CompeteRepository::class)]
class Compete
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'competes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Crew $crew = null;

    #[ORM\ManyToOne(inversedBy: 'competes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Hunt $hunt = null;

    #[ORM\Column]
    private ?int $crewScore = null;

    public function getId(): ?int
    {
        return $this->id;
    }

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
