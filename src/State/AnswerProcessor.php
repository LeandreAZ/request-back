<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\AnswerInput;
use App\Dto\AnswerResult;
use App\Entity\Participate;
use App\Entity\Play;
use App\Entity\Riddle;
use App\Enum\ParticipationStatus;
use App\Repository\ParticipateRepository;
use App\Repository\PlayRepository;
use App\Repository\RiddleRepository;
use App\Service\AnswerChecker;
use App\Service\CrewScoreCalculator;
use App\Service\CurrentPlayer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProcessorInterface<AnswerInput, AnswerResult>
 */
final readonly class AnswerProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CurrentPlayer $currentPlayer,
        private ParticipateRepository $participateRepository,
        private RiddleRepository $riddleRepository,
        private PlayRepository $playRepository,
        private AnswerChecker $answerChecker,
        private ClockInterface $clock,
        private CrewScoreCalculator $crewScoreCalculator,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): AnswerResult
    {
        $participation = $this->participateRepository->findOneBy([
            'participant' => $this->currentPlayer->get(),
            'hunt' => $uriVariables['huntId'],
        ]) ?? throw new NotFoundHttpException('You did not join this hunt.');

        if (ParticipationStatus::IN_PROGRESS !== $participation->getParticipationStatus()) {
            throw new ConflictHttpException('The hunt is not in progress.');
        }

        if (!$participation->isRiddleRunning()) {
            throw new ConflictHttpException('Start the riddle first.');
        }

        $riddle = $this->findRiddle($participation, $participation->getCurrentRiddle() ?? 0)
            ?? throw new NotFoundHttpException('Riddle not found.');

        $correct = $this->answerChecker->isCorrect($riddle, $data);
        $finished = false;

        $elapsed = $participation->recordElapsedTime($this->clock->now());
        $play = $this->playRepository->findCurrentPlay($participation) ?? $this->createPlay($participation, $riddle);
        $play->addRiddleTime($elapsed);
        if ($correct || $riddle->hasPenalty()) {
            $play->setAttempts(($play->getAttempts() ?? 0) + 1);
        }

        if (!$correct) {
            if ($riddle->hasPenalty()) {
                $malus = $riddle->getMalus() ?? 0;
                $play->setRiddleMalus($play->getRiddleMalus() + $malus);
                $participation->setCurrentMalus(($participation->getCurrentMalus() ?? 0) + $malus);
            }
        } else {
            $participation->setLastTimeCheckpoint(null);
            $next = $this->findRiddle($participation, ($riddle->getRiddleOrder() ?? 0) + 1);

            if (null !== $next) {
                $participation->setCurrentRiddle($next->getRiddleOrder() ?? 0);
                $this->createPlay($participation, $next);
            } else {
                $participation->setParticipationStatus(ParticipationStatus::FINISHED);
                $finished = true;
            }
        }

        $participation->refreshScore();

        $this->entityManager->flush();
        if ($finished) {
            $this->crewScoreCalculator->refresh($participation->getParticipant(), $participation->getHunt());
            $this->entityManager->flush();
        }

        return $this->result($correct, $participation);
    }

    private function findRiddle(Participate $participation, int $order): ?Riddle
    {
        return $this->riddleRepository->findOneBy(['hunt' => $participation->getHunt(), 'riddleOrder' => $order]);
    }

    private function createPlay(Participate $participation, Riddle $riddle): Play
    {
        $play = new Play()
            ->setParticipant($participation->getParticipant())
            ->setRiddle($riddle)
            ->setAttempts(0)
            ->setRiddleTime(0);

        $this->entityManager->persist($play);

        return $play;
    }

    private function result(bool $correct, Participate $participation): AnswerResult
    {
        return new AnswerResult(
            correct: $correct,
            participationStatus: $participation->getParticipationStatus()->value ?? '',
            score: $participation->getScore() ?? 0,
            currentRiddle: $participation->getCurrentRiddle() ?? 0,
            currentTime: $participation->getCurrentTime() ?? 0,
            currentMalus: $participation->getCurrentMalus() ?? 0,
        );
    }
}
