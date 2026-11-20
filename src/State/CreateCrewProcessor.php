<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\CreateCrewInput;
use App\Dto\CrewView;
use App\Entity\Compete;
use App\Entity\Crew;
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
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * @implements ProcessorInterface<CreateCrewInput, CrewView>
 */
final readonly class CreateCrewProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CurrentPlayer $currentPlayer,
        private HuntRepository $huntRepository,
        private CrewRepository $crewRepository,
        private ParticipateRepository $participateRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private ClockInterface $clock,
        private BelongRepository $belongRepository,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): CrewView
    {
        $player = $this->currentPlayer->get();
        $hunt = $this->huntRepository->findPlayable((int) $uriVariables['huntId'], $this->clock->now())
            ?? throw new NotFoundHttpException('Hunt not found.');

        if ($hunt->getIsIndividual()) {
            throw new UnprocessableEntityHttpException('This hunt is played alone, not in crews.');
        }

        // A designer cannot play a hunt created by his own team, so he cannot take a place in a crew either
        if (null !== $this->belongRepository->findOneBy(['participant' => $player, 'team' => $hunt->getTeam()])) {
            throw new AccessDeniedHttpException('You cannot play a hunt designed by your own team.');
        }

        if (null !== $this->crewRepository->findOneByMemberAndHunt($player, $hunt)) {
            throw new ConflictHttpException('You are already in a crew for this hunt.');
        }

        if (null !== $this->participateRepository->findOneBy(['participant' => $player, 'hunt' => $hunt])) {
            throw new ConflictHttpException('You already joined this hunt.');
        }

        if ($this->crewRepository->isLabelTaken((string) $data->label, $hunt)) {
            throw new ConflictHttpException('A crew with this name already exists for this hunt.');
        }

        $crew = new Crew()
            ->setLabel(trim((string) $data->label))
            ->setFounder($player);
        $crew->setPassword($this->passwordHasher->hashPassword($crew, (string) $data->password));

        $join = new Join()->setParticipant($player);
        $crew->addJoin($join);

        $compete = new Compete()->setHunt($hunt)->setCrewScore(0);
        $crew->addCompete($compete);

        $this->entityManager->persist($crew);
        $this->entityManager->persist($join);
        $this->entityManager->persist($compete);
        $this->entityManager->flush();

        return CrewView::fromCrew($crew, $hunt, $player, $this->participateRepository->hasCrewStarted($crew, $hunt));
    }
}
