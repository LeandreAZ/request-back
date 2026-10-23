<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\JoinHuntInput;
use App\Entity\Participate;
use App\Entity\Play;
use App\Enum\ParticipationStatus;
use App\Repository\BelongRepository;
use App\Repository\CrewRepository;
use App\Repository\HuntRepository;
use App\Repository\ParticipateRepository;
use App\Repository\RiddleRepository;
use App\Service\CurrentPlayer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * @implements ProcessorInterface<JoinHuntInput, Participate>
 */
final readonly class JoinHuntProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CurrentPlayer $currentPlayer,
        private HuntRepository $huntRepository,
        private ParticipateRepository $participateRepository,
        private RiddleRepository $riddleRepository,
        private BelongRepository $belongRepository,
        private ClockInterface $clock,
        private UserPasswordHasherInterface $passwordHasher,
        private CrewRepository $crewRepository,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Participate
    {
        $player = $this->currentPlayer->get();
        $hunt = $this->huntRepository->find($uriVariables['huntId'])
            ?? throw new NotFoundHttpException('Hunt not found.');

        $now = $this->clock->now();
        if (!$hunt->isAvailable() || $now < $hunt->getDateStart() || $now > $hunt->getDateEnd()) {
            throw new UnprocessableEntityHttpException('This hunt is not open.');
        }

        if ($now->modify(\sprintf('+%d seconds', $hunt->getDuration())) > $hunt->getDateEnd()) {
            throw new UnprocessableEntityHttpException('Cette chasse se termine trop tôt : vous n\'auriez pas le temps de la finir.');
        }

        if ($hunt->isPrivate() && !$this->passwordHasher->isPasswordValid($hunt, $data->password ?? '')) {
            throw new AccessDeniedHttpException('Code d\'accès incorrect.');
        }

        if (null !== $this->participateRepository->findOneBy(['participant' => $player, 'hunt' => $hunt])) {
            throw new ConflictHttpException('You already joined this hunt.');
        }

        if (!$hunt->getIsIndividual() && null === $this->crewRepository->findOneByMemberAndHunt($player, $hunt)) {
            throw new UnprocessableEntityHttpException('This hunt is played in crews: join or create a crew first.');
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
