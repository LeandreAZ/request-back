<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Repository\PlayRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: PlayRepository::class)]
#[ApiResource(
    operations: [new GetCollection(), new Get()],
    normalizationContext: ['groups' => ['play:read']],
)]
#[ORM\UniqueConstraint(name: 'UNIQ_PLAY', columns: ['participant_id', 'riddle_id'])]
class Play
{
    #[ORM\Id]
    #[ORM\ManyToOne(inversedBy: 'plays')]
    #[ORM\JoinColumn]
    #[Groups(['play:read'])]
    private ?User $participant = null;

    #[ORM\Id]
    #[ORM\ManyToOne(inversedBy: 'plays')]
    #[ORM\JoinColumn]
    #[Groups(['play:read'])]
    private ?Riddle $riddle = null;

    #[ORM\Column]
    #[Groups(['play:read'])]
    private ?int $attempts = null;

    #[ORM\Column]
    #[Groups(['play:read'])]
    private ?int $riddleTime = null;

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
}
