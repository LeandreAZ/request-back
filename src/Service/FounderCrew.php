<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Crew;
use App\Entity\Hunt;
use App\Entity\User;
use App\Repository\CrewRepository;
use App\Repository\HuntRepository;
use App\Repository\ParticipateRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final readonly class FounderCrew
{
    public function __construct(
        private CurrentPlayer $currentPlayer,
        private HuntRepository $huntRepository,
        private CrewRepository $crewRepository,
        private ParticipateRepository $participateRepository,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return array{0: Crew, 1: Hunt, 2: User} the crew, its hunt and its founder
     */
    public function get(int $huntId): array
    {
        $player = $this->currentPlayer->get();
        $hunt = $this->huntRepository->findPlayable($huntId, $this->clock->now())
            ?? throw new NotFoundHttpException('Hunt not found.');
        $crew = $this->crewRepository->findOneByMemberAndHunt($player, $hunt)
            ?? throw new NotFoundHttpException('You are not in a crew for this hunt.');

        if ($crew->getFounder() !== $player) {
            throw new AccessDeniedHttpException('Only the founder can manage the crew.');
        }

        if ($this->participateRepository->hasCrewStarted($crew, $hunt)) {
            throw new ConflictHttpException('This crew has already started the hunt: it cannot be changed.');
        }

        return [$crew, $hunt, $player];
    }
}
