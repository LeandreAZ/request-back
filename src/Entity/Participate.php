<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Enum\ParticipationStatus;
use App\Repository\ParticipateRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ParticipateRepository::class)]
#[ApiResource(
    operations: [new GetCollection(), new Get(), new Post(), new Patch()],
)]
class Participate
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'participations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $participant = null;

    #[ORM\ManyToOne(inversedBy: 'participations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Hunt $hunt = null;

    #[ORM\Column(enumType: ParticipationStatus::class)]
    private ?ParticipationStatus $participationStatus = null;

    #[ORM\Column]
    private ?int $score = null;

    #[ORM\Column]
    private ?int $currentRiddle = null;

    #[ORM\Column]
    private ?int $currentTime = null;

    #[ORM\Column]
    private ?int $currentMalus = null;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getHunt(): ?Hunt
    {
        return $this->hunt;
    }

    public function setHunt(?Hunt $hunt): static
    {
        $this->hunt = $hunt;

        return $this;
    }

    public function getParticipationStatus(): ?ParticipationStatus
    {
        return $this->participationStatus;
    }

    public function setParticipationStatus(ParticipationStatus $participationStatus): static
    {
        $this->participationStatus = $participationStatus;

        return $this;
    }

    public function getScore(): ?int
    {
        return $this->score;
    }

    public function setScore(int $score): static
    {
        $this->score = $score;

        return $this;
    }

    public function getCurrentRiddle(): ?int
    {
        return $this->currentRiddle;
    }

    public function setCurrentRiddle(int $currentRiddle): static
    {
        $this->currentRiddle = $currentRiddle;

        return $this;
    }

    public function getCurrentTime(): ?int
    {
        return $this->currentTime;
    }

    public function setCurrentTime(int $currentTime): static
    {
        $this->currentTime = $currentTime;

        return $this;
    }

    public function getCurrentMalus(): ?int
    {
        return $this->currentMalus;
    }

    public function setCurrentMalus(int $currentMalus): static
    {
        $this->currentMalus = $currentMalus;

        return $this;
    }
}
