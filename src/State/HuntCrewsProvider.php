<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Dto\CrewView;
use App\Repository\CrewRepository;
use App\Repository\HuntRepository;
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

        return array_map(
            static fn ($crew) => CrewView::fromCrew($crew, $hunt, $viewer),
            $this->crewRepository->findByHunt($hunt),
        );
    }
}
