<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Participate;
use App\Enum\ParticipationStatus;
use App\Repository\ParticipateRepository;
use App\Service\CurrentPlayer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProcessorInterface<null, Participate>
 */
final readonly class NextRiddleProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CurrentPlayer $currentPlayer,
        private ParticipateRepository $participateRepository,
        private ClockInterface $clock,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Participate
    {
        $participation = $this->participateRepository->findOneBy([
            'participant' => $this->currentPlayer->get(),
            'hunt' => $uriVariables['huntId'],
        ]) ?? throw new NotFoundHttpException('You did not join this hunt.');

        if (ParticipationStatus::IN_PROGRESS !== $participation->getParticipationStatus()) {
            throw new ConflictHttpException('The hunt is not in progress.');
        }

        if ($participation->isRiddleRunning()) {
            throw new ConflictHttpException('The riddle is already started.');
        }

        $participation->setLastTimeCheckpoint($this->clock->now());
        $this->entityManager->flush();

        return $participation;
    }
}
