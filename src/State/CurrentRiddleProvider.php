<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Entity\Riddle;
use App\Enum\ParticipationStatus;
use App\Repository\ParticipateRepository;
use App\Repository\RiddleRepository;
use App\Service\CurrentPlayer;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProviderInterface<Riddle>
 */
final class CurrentRiddleProvider implements ProviderInterface
{
    public function __construct(
        private readonly ParticipateRepository $participateRepository,
        private readonly RiddleRepository $riddleRepository,
        private readonly CurrentPlayer $currentPlayer,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): Riddle
    {
        $participation = $this->participateRepository->findOneBy([
            'participant' => $this->currentPlayer->get(),
            'hunt' => $uriVariables['huntId'],
        ]) ?? throw new NotFoundHttpException('You did not join this hunt.');

        $status = $participation->getParticipationStatus();

        if (ParticipationStatus::FINISHED === $status) {
            throw new NotFoundHttpException('This hunt is already finished.');
        }

        if (ParticipationStatus::PAUSED === $status) {
            throw new ConflictHttpException('The hunt is paused, resume it first.');
        }

        return $this->riddleRepository->findOneBy([
            'hunt' => $participation->getHunt(),
            'riddleOrder' => $participation->getCurrentRiddle(),
        ]) ?? throw new NotFoundHttpException('Current riddle not found.');
    }
}
