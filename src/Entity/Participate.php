<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Dto\AnswerInput;
use App\Dto\AnswerResult;
use App\Dto\JoinHuntInput;
use App\Dto\LeaderboardEntry;
use App\Enum\ParticipationStatus;
use App\Repository\ParticipateRepository;
use App\State\AnswerProcessor;
use App\State\JoinHuntProcessor;
use App\State\LeaderboardProvider;
use App\State\MyParticipationProvider;
use App\State\MyParticipationsProvider;
use App\State\NextRiddleProcessor;
use App\State\PauseResumeProcessor;
use App\Validator\NotOwnTeamHunt;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: ParticipateRepository::class)]
#[ApiResource(
    operations: [
        new Post(
            uriTemplate: '/hunts/{huntId}/participation',
            uriVariables: ['huntId' => new Link(toProperty: 'hunt', fromClass: Hunt::class)],
            security: "is_granted('ROLE_USER')",
            input: JoinHuntInput::class,
            read: false,
            processor: JoinHuntProcessor::class,
        ),
        new Get(
            uriTemplate: '/hunts/{huntId}/participation',
            uriVariables: ['huntId' => new Link(toProperty: 'hunt', fromClass: Hunt::class)],
            security: "is_granted('ROLE_USER')",
            provider: MyParticipationProvider::class,
        ),
        new Patch(
            uriTemplate: '/hunts/{huntId}/participation',
            uriVariables: ['huntId' => new Link(toProperty: 'hunt', fromClass: Hunt::class)],
            denormalizationContext: ['groups' => ['participate:update']],
            security: "is_granted('ROLE_USER')",
            provider: MyParticipationProvider::class,
            processor: PauseResumeProcessor::class,
        ),
        new Post(
            uriTemplate: '/hunts/{huntId}/next-riddle',
            uriVariables: ['huntId' => new Link(toProperty: 'hunt', fromClass: Hunt::class)],
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: false,
            read: false,
            processor: NextRiddleProcessor::class,
        ),
        new GetCollection(
            uriTemplate: '/me/participations',
            normalizationContext: ['groups' => ['participate:read', 'my-participation:read']],
            security: "is_granted('ROLE_USER')",
            provider: MyParticipationsProvider::class,
        ),
        new Post(
            uriTemplate: '/hunts/{huntId}/answer',
            uriVariables: ['huntId' => new Link(toProperty: 'hunt', fromClass: Hunt::class)],
            status: 200,
            normalizationContext: ['groups' => ['answer:read']],
            denormalizationContext: ['groups' => ['answer:write']],
            security: "is_granted('ROLE_USER')",
            input: AnswerInput::class,
            output: AnswerResult::class,
            read: false,
            processor: AnswerProcessor::class,
        ),
        new GetCollection(
            uriTemplate: '/hunts/{huntId}/leaderboard',
            uriVariables: ['huntId' => new Link(toProperty: 'hunt', fromClass: Hunt::class)],
            paginationEnabled: false,
            normalizationContext: ['groups' => ['leaderboard:read']],
            output: LeaderboardEntry::class,
            provider: LeaderboardProvider::class,
        ),
    ],
    normalizationContext: ['groups' => ['participate:read']],
)]
#[ORM\UniqueConstraint(name: 'UNIQ_PARTICIPATE', columns: ['participant_id', 'hunt_id'])]
#[UniqueEntity(fields: ['participant', 'hunt'], message: 'Ce joueur participe déjà à cette chasse.', errorPath: 'hunt')]
#[NotOwnTeamHunt]
class Participate
{
    #[ORM\Id]
    #[ORM\ManyToOne(inversedBy: 'participations')]
    #[ORM\JoinColumn]
    #[Groups(['participate:read'])]
    private ?User $participant = null;

    #[ORM\Id]
    #[ORM\ManyToOne(inversedBy: 'participations')]
    #[ORM\JoinColumn]
    #[Groups(['participate:read'])]
    private ?Hunt $hunt = null;

    #[ORM\Column(enumType: ParticipationStatus::class)]
    #[Groups(['participate:read', 'participate:update'])]
    private ?ParticipationStatus $participationStatus = null;

    #[ORM\Column]
    #[Groups(['participate:read'])]
    private ?int $score = null;

    #[ORM\Column]
    #[Groups(['participate:read'])]
    private ?int $currentRiddle = null;

    #[ORM\Column(name: '`current_time`')]
    #[Groups(['participate:read'])]
    private ?int $currentTime = null;

    #[ORM\Column]
    #[Groups(['participate:read'])]
    private ?int $currentMalus = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lastTimeCheckpoint = null;

    private ?\DateTimeImmutable $clockReference = null;

    /**
     * équipe du joueur pour cette chasse, non persistée : remplie par le provider qui liste les participations.
     */
    private ?Crew $crew = null;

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

    public function getLastTimeCheckpoint(): ?\DateTimeImmutable
    {
        return $this->lastTimeCheckpoint;
    }

    public function setLastTimeCheckpoint(?\DateTimeImmutable $lastTimeCheckpoint): static
    {
        $this->lastTimeCheckpoint = $lastTimeCheckpoint;

        return $this;
    }

    #[Groups(['participate:read'])]
    public function isRiddleRunning(): bool
    {
        return null !== $this->lastTimeCheckpoint;
    }

    public function setClockReference(\DateTimeImmutable $now): static
    {
        $this->clockReference = $now;

        return $this;
    }

    public function setCrew(?Crew $crew): static
    {
        $this->crew = $crew;

        return $this;
    }

    #[Groups(['my-participation:read'])]
    public function getCrewLabel(): ?string
    {
        return $this->crew?->getLabel();
    }

    #[Groups(['my-participation:read'])]
    public function getCrewId(): ?int
    {
        return $this->crew?->getId();
    }

    #[Groups(['participate:read'])]
    public function getElapsedTime(): int
    {
        $time = $this->currentTime ?? 0;

        if (null === $this->lastTimeCheckpoint || null === $this->clockReference) {
            return $time;
        }

        return $time + max(0, $this->clockReference->getTimestamp() - $this->lastTimeCheckpoint->getTimestamp());
    }

    public function refreshScore(): static
    {
        $this->score = ($this->currentTime ?? 0) + ($this->currentMalus ?? 0);

        return $this;
    }

    public function recordElapsedTime(\DateTimeImmutable $now): int
    {
        if (null === $this->lastTimeCheckpoint) {
            return 0;
        }

        $elapsed = max(0, $now->getTimestamp() - $this->lastTimeCheckpoint->getTimestamp());
        $this->currentTime = ($this->currentTime ?? 0) + $elapsed;
        $this->lastTimeCheckpoint = $now;

        return $elapsed;
    }
}
