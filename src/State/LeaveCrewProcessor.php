<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Repository\CrewRepository;
use App\Repository\HuntRepository;
use App\Repository\ParticipateRepository;
use App\Service\CurrentPlayer;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProcessorInterface<null, null>
 */
final readonly class LeaveCrewProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CurrentPlayer $currentPlayer,
        private HuntRepository $huntRepository,
        private CrewRepository $crewRepository,
        private ParticipateRepository $participateRepository,
        private ClockInterface $clock,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $player = $this->currentPlayer->get();
        $hunt = $this->huntRepository->findPlayable((int) $uriVariables['huntId'], $this->clock->now())
            ?? throw new NotFoundHttpException('Hunt not found.');
        $crew = $this->crewRepository->findOneByMemberAndHunt($player, $hunt)
            ?? throw new NotFoundHttpException('You are not in a crew for this hunt.');

        if ($this->participateRepository->hasCrewStarted($crew, $hunt)) {
            throw new ConflictHttpException('This crew has already started the hunt: you cannot leave it.');
        }

        foreach ($crew->getJoins() as $join) {
            if ($join->getParticipant() === $player) {
                $crew->removeJoin($join);
                $this->entityManager->remove($join);
            }
        }

        $remaining = array_values($crew->getJoins()->toArray());
        if ([] === $remaining) {
            $this->entityManager->remove($crew);
        } elseif ($crew->getFounder() === $player) {
            $crew->setFounder($remaining[random_int(0, \count($remaining) - 1)]->getParticipant());
        }

        $this->entityManager->flush();

        return null;
    }
}
