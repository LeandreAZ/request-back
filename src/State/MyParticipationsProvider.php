<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Participate;
use App\Repository\CrewRepository;
use App\Repository\ParticipateRepository;
use App\Service\CurrentPlayer;
use Psr\Clock\ClockInterface;

/**
 * @implements ProviderInterface<Participate>
 */
final class MyParticipationsProvider implements ProviderInterface
{
    public function __construct(
        private readonly ParticipateRepository $participateRepository,
        private readonly CrewRepository $crewRepository,
        private readonly CurrentPlayer $currentPlayer,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * @return list<Participate>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $now = $this->clock->now();
        $player = $this->currentPlayer->get();
        $participations = $this->participateRepository->findByParticipantWithHunt($player);

        // l'équipe n'a de sens que pour les chasses en équipe : une seule requête pour toutes
        $teamHunts = [];
        foreach ($participations as $participation) {
            $hunt = $participation->getHunt();
            if (null !== $hunt && false === $hunt->getIsIndividual()) {
                $teamHunts[] = $hunt;
            }
        }
        $crews = $this->crewRepository->findByMemberForHunts($player, $teamHunts);

        foreach ($participations as $participation) {
            $participation->setClockReference($now);
            $participation->setCrew($crews[$participation->getHunt()?->getId()] ?? null);
        }

        return $participations;
    }
}
