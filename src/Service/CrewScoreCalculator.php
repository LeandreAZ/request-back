<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Crew;
use App\Entity\Hunt;
use App\Entity\User;
use App\Repository\CompeteRepository;
use App\Repository\CrewRepository;
use App\Repository\ParticipateRepository;

final readonly class CrewScoreCalculator
{
    public function __construct(
        private CrewRepository $crewRepository,
        private CompeteRepository $competeRepository,
        private ParticipateRepository $participateRepository,
    ) {
    }

    public function refresh(User $player, Hunt $hunt): void
    {
        if ($hunt->getIsIndividual()) {
            return;
        }

        $crew = $this->crewRepository->findOneByMemberAndHunt($player, $hunt);
        if (null !== $crew) {
            $this->refreshCrew($crew, $hunt);
        }
    }

    public function refreshCrew(Crew $crew, Hunt $hunt): void
    {
        $compete = $this->competeRepository->findOneBy(['crew' => $crew, 'hunt' => $hunt]);
        if (null === $compete) {
            return;
        }

        $scores = [];
        foreach ($this->participateRepository->findFinishedByCrew($crew, $hunt) as $participation) {
            $scores[] = $participation->getScore() ?? 0;
        }

        $compete->setCrewScore([] === $scores
            ? 0
            : (int) round(array_sum($scores) * $hunt->getNbMaxParticipants() / \count($scores)));
    }
}
