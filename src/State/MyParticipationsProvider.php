<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Participate;
use App\Repository\ParticipateRepository;
use App\Service\CurrentPlayer;

/**
 * @implements ProviderInterface<Participate>
 */
final class MyParticipationsProvider implements ProviderInterface
{
    public function __construct(
        private readonly ParticipateRepository $participateRepository,
        private readonly CurrentPlayer $currentPlayer,
    ) {
    }

    /**
     * @return list<Participate>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return $this->participateRepository->findBy(['participant' => $this->currentPlayer->get()]);
    }
}
