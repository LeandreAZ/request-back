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
final readonly class MyCrewProvider implements ProviderInterface
{
    public function __construct(
        private HuntRepository $huntRepository,
        private CrewRepository $crewRepository,
        private ParticipateRepository $participateRepository,
        private CurrentPlayer $currentPlayer,
        private ClockInterface $clock,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): CrewView
    {
        $player = $this->currentPlayer->get();
        $hunt = $this->huntRepository->findPlayable((int) $uriVariables['huntId'], $this->clock->now())
            ?? throw new NotFoundHttpException('Hunt not found.');

        $crew = $this->crewRepository->findOneByMemberAndHunt($player, $hunt)
            ?? throw new NotFoundHttpException('You are not in a crew for this hunt.');

        return CrewView::fromCrew($crew, $hunt, $player, $this->participateRepository->hasCrewStarted($crew, $hunt));
    }
}
