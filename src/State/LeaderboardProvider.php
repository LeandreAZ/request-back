<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Dto\LeaderboardEntry;
use App\Dto\LeaderboardPlayer;
use App\Repository\ParticipateRepository;

/**
 * @implements ProviderInterface<LeaderboardEntry>
 */
final class LeaderboardProvider implements ProviderInterface
{
    public function __construct(private readonly ParticipateRepository $participateRepository)
    {
    }

    /**
     * @return list<LeaderboardEntry>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $entries = [];

        foreach ($this->participateRepository->findLeaderboard((int) $uriVariables['huntId']) as $index => $participation) {
            $player = $participation->getParticipant();

            $entries[] = new LeaderboardEntry(
                rank: $index + 1,
                player: new LeaderboardPlayer(
                    firstName: $player?->getFirstName() ?? '',
                    lastName: $player?->getLastName() ?? '',
                ),
                score: $participation->getScore() ?? 0,
                time: $participation->getCurrentTime() ?? 0,
                malus: $participation->getCurrentMalus() ?? 0,
            );
        }

        return $entries;
    }
}
