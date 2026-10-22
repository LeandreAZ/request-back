<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Dto\CrewLeaderboardEntry;
use App\Repository\CompeteRepository;
use App\Repository\HuntRepository;
use App\Repository\ParticipateRepository;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProviderInterface<CrewLeaderboardEntry>
 */
final readonly class CrewLeaderboardProvider implements ProviderInterface
{
    public function __construct(
        private HuntRepository $huntRepository,
        private CompeteRepository $competeRepository,
        private ParticipateRepository $participateRepository,
    ) {
    }

    /**
     * @return list<CrewLeaderboardEntry>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $hunt = $this->huntRepository->find((int) $uriVariables['huntId'])
            ?? throw new NotFoundHttpException('Hunt not found.');

        $entries = [];
        foreach ($this->competeRepository->findLeaderboard($hunt) as $index => $compete) {
            $crew = $compete->getCrew();
            if (null === $crew) {
                continue;
            }

            $entries[] = new CrewLeaderboardEntry(
                rank: $index + 1,
                crewId: (int) $crew->getId(),
                label: (string) $crew->getLabel(),
                crewScore: $compete->getCrewScore() ?? 0,
                finishedMembers: \count($this->participateRepository->findFinishedByCrew($crew, $hunt)),
                members: $crew->getJoins()->count(),
            );
        }

        return $entries;
    }
}
