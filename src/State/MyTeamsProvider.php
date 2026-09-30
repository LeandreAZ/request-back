<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Team;
use App\Repository\TeamRepository;
use App\Service\CurrentPlayer;

/**
 * @implements ProviderInterface<Team>
 */
final class MyTeamsProvider implements ProviderInterface
{
    public function __construct(
        private readonly TeamRepository $teamRepository,
        private readonly CurrentPlayer $currentPlayer,
    ) {
    }

    /**
     * @return list<Team>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return $this->teamRepository->findByMember($this->currentPlayer->get());
    }
}
