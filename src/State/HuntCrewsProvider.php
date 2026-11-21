<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Dto\CrewView;
use App\Repository\CrewRepository;
use App\Repository\HuntRepository;
use App\Repository\ParticipateRepository;
use App\Service\CurrentPlayer;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProviderInterface<CrewView>
 */
final readonly class HuntCrewsProvider implements ProviderInterface
{
    public function __construct(
        private HuntRepository $huntRepository,
        private CrewRepository $crewRepository,
        private ParticipateRepository $participateRepository,
        private CurrentPlayer $currentPlayer,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return list<CrewView>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $viewer = $this->currentPlayer->get();
        $hunt = $this->huntRepository->findPlayable((int) $uriVariables['huntId'], $this->clock->now())
            ?? throw new NotFoundHttpException('Hunt not found.');

        $startedCrewIds = $this->participateRepository->findStartedCrewIds($hunt);
        $crews = [];
        foreach ($this->crewRepository->findByHunt($hunt) as $crew) {
            $isLocked = \in_array($crew->getId(), $startedCrewIds, true);
            $crews[] = CrewView::fromCrew($crew, $hunt, $viewer, $isLocked, false);
        }

        return $crews;
    }
}
