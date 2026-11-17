<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Participate;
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
        $participations = $this->participateRepository->findBy(['participant' => $this->currentPlayer->get()]);

        foreach ($participations as $participation) {
            $participation->setClockReference($now);
        }

        return $participations;
    }
}
