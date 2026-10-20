<?php

namespace App\Entity;

use App\Repository\JoinRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: JoinRepository::class)]
#[ORM\Table(name: '`join`')]
class Join
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'joins')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Crew $crew = null;

    #[ORM\ManyToOne(inversedBy: 'joins')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $participant = null;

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

    public function getParticipant(): ?User
    {
        return $this->participant;
    }

    public function setParticipant(?User $participant): static
    {
        $this->participant = $participant;

        return $this;
    }
}
