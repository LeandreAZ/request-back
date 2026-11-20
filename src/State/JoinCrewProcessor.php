<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\CrewView;
use App\Dto\JoinCrewInput;
use App\Entity\Join;
use App\Repository\BelongRepository;
use App\Repository\CrewRepository;
use App\Repository\HuntRepository;
use App\Repository\ParticipateRepository;
use App\Service\CurrentPlayer;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProcessorInterface<JoinCrewInput, CrewView>
 */
final readonly class JoinCrewProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CurrentPlayer $currentPlayer,
        private HuntRepository $huntRepository,
        private CrewRepository $crewRepository,
        private ParticipateRepository $participateRepository,
        private ClockInterface $clock,
        private BelongRepository $belongRepository,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): CrewView
    {
        $player = $this->currentPlayer->get();
        $hunt = $this->huntRepository->findPlayable((int) $uriVariables['huntId'], $this->clock->now())
            ?? throw new NotFoundHttpException('Hunt not found.');
        $crew = $this->crewRepository->findOneByIdAndHunt((int) $uriVariables['crewId'], $hunt)
            ?? throw new NotFoundHttpException('Crew not found for this hunt.');

        // A designer cannot play a hunt created by his own team, so he cannot take a place in a crew either
        if (null !== $this->belongRepository->findOneBy(['participant' => $player, 'team' => $hunt->getTeam()])) {
            throw new AccessDeniedHttpException('You cannot play a hunt designed by your own team.');
        }

        // the code is entered manually, so spaces around it and case are ignored
        if (!hash_equals(
            mb_strtolower((string) $crew->getPassword()),
            mb_strtolower(trim((string) $data->password)),
        )) {
            throw new AccessDeniedHttpException('Code d\'équipe incorrect.');
        }

        if (null !== $this->crewRepository->findOneByMemberAndHunt($player, $hunt)) {
            throw new ConflictHttpException('You are already in a crew for this hunt.');
        }

        if ($this->participateRepository->hasCrewStarted($crew, $hunt)) {
            throw new ConflictHttpException('This crew has already started the hunt.');
        }

        if ($crew->getJoins()->count() >= $hunt->getNbMaxParticipants()) {
            throw new ConflictHttpException('This crew is full.');
        }

        $join = new Join()->setParticipant($player);
        $crew->addJoin($join);
        $this->entityManager->persist($join);
        $this->entityManager->flush();

        return CrewView::fromCrew($crew, $hunt, $player, $this->participateRepository->hasCrewStarted($crew, $hunt));
    }
}
