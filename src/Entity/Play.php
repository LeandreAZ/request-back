<?php

namespace App\Entity;

use App\Repository\PlayRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PlayRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_PLAY', columns: ['participant_id', 'riddle_id'])]
class Play
{
    #[ORM\Id]
    #[ORM\ManyToOne(inversedBy: 'plays')]
    #[ORM\JoinColumn]
    private ?User $participant = null;

    #[ORM\Id]
    #[ORM\ManyToOne(inversedBy: 'plays')]
    #[ORM\JoinColumn]
    private ?Riddle $riddle = null;

    #[ORM\Column]
    private ?int $attempts = null;

    #[ORM\Column]
    private ?int $riddleTime = null;

    #[ORM\Column(options: ['default' => 0])]
    private ?int $riddleMalus = 0;

    public function getParticipant(): ?User
    {
        return $this->participant;
    }

    public function setParticipant(?User $participant): static
    {
        $this->participant = $participant;

        return $this;
    }

    public function getRiddle(): ?Riddle
    {
        return $this->riddle;
    }

    public function setRiddle(?Riddle $riddle): static
    {
        $this->riddle = $riddle;

        return $this;
    }

    public function getAttempts(): ?int
    {
        return $this->attempts;
    }

    public function setAttempts(int $attempts): static
    {
        $this->attempts = $attempts;

        return $this;
    }

    public function getRiddleTime(): ?int
    {
        return $this->riddleTime;
    }

    public function setRiddleTime(int $riddleTime): static
    {
        $this->riddleTime = $riddleTime;

        return $this;
    }

    public function addRiddleTime(int $seconds): static
    {
        $this->riddleTime = ($this->riddleTime ?? 0) + $seconds;

        return $this;
    }

    public function getRiddleMalus(): int
    {
        return $this->riddleMalus;
    }

    public function setRiddleMalus(int $riddleMalus): static
    {
        $this->riddleMalus = $riddleMalus;

        return $this;
    }
}
