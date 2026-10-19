<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Participate;
use App\Entity\Play;
use App\Enum\ParticipationStatus;
use App\Repository\BelongRepository;
use App\Repository\HuntRepository;
use App\Repository\ParticipateRepository;
use App\Repository\RiddleRepository;
use App\Service\CurrentPlayer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * @implements ProcessorInterface<null, Participate>
 */
final class JoinHuntProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CurrentPlayer $currentPlayer,
        private readonly HuntRepository $huntRepository,
        private readonly ParticipateRepository $participateRepository,
        private readonly RiddleRepository $riddleRepository,
        private readonly BelongRepository $belongRepository,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Participate
    {
        $player = $this->currentPlayer->get();
        $hunt = $this->huntRepository->find($uriVariables['huntId'])
            ?? throw new NotFoundHttpException('Hunt not found.');

        $now = new \DateTimeImmutable();
        if (!$hunt->isAvailable() || $now < $hunt->getDateStart() || $now > $hunt->getDateEnd()) {
            throw new UnprocessableEntityHttpException('This hunt is not open.');
        }

        if (null !== $this->participateRepository->findOneBy(['participant' => $player, 'hunt' => $hunt])) {
            throw new ConflictHttpException('You already joined this hunt.');
        }

        // A designer cannot play a hunt created by his own team
        if (null !== $this->belongRepository->findOneBy(['participant' => $player, 'team' => $hunt->getTeam()])) {
            throw new AccessDeniedHttpException('You cannot play a hunt designed by your own team.');
        }

        $firstRiddle = $this->riddleRepository->findOneBy(['hunt' => $hunt], ['riddleOrder' => 'ASC'])
            ?? throw new UnprocessableEntityHttpException('This hunt has no riddle.');

        $participation = new Participate()
            ->setParticipant($player)
            ->setHunt($hunt)
            ->setParticipationStatus(ParticipationStatus::IN_PROGRESS)
            ->setScore(0)
            ->setCurrentRiddle($firstRiddle->getRiddleOrder())
            ->setCurrentTime(0)
            ->setCurrentMalus(0)
            ->setLastTimeCheckpoint($now);

        $play = new Play()
            ->setParticipant($player)
            ->setRiddle($firstRiddle)
            ->setAttempts(0)
            ->setRiddleTime(0);

        $this->entityManager->persist($participation);
        $this->entityManager->persist($play);
        $this->entityManager->flush();

        return $participation;
    }
}
