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
use App\Service\CurrentPlayer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProcessorInterface<AnswerInput, AnswerResult>
 */
final class AnswerProcessor implements ProcessorInterface
{
    private const int MAX_POINTS_PER_RIDDLE = 1000;

    private const int MAX_POINTS_IN_MINIMUM_TIME = 60;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CurrentPlayer $currentPlayer,
        private readonly ParticipateRepository $participateRepository,
        private readonly RiddleRepository $riddleRepository,
        private readonly PlayRepository $playRepository,
        private readonly AnswerChecker $answerChecker,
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

        $riddle = $this->findRiddle($participation, $participation->getCurrentRiddle() ?? 0)
            ?? throw new NotFoundHttpException('Riddle not found.');

        $correct = $this->answerChecker->isCorrect($riddle, $data);

        $elapsed = $participation->addElapsedTime(new \DateTimeImmutable());
        $play = $this->playRepository->findCurrentPlay($participation) ?? $this->createPlay($participation, $riddle);
        $play->addRiddleTime($elapsed)->setAttempts(($play->getAttempts() ?? 0) + 1);

        if (!$correct) {
            $participation->setCurrentMalus(($participation->getCurrentMalus() ?? 0) + ($riddle->getMalus() ?? 0));
        } else {
            $participation->setScore(($participation->getScore() ?? 0) + $this->riddlePoints($play, $riddle));

            $next = $this->findRiddle($participation, ($riddle->getRiddleOrder() ?? 0) + 1);

            if (null !== $next) {
                $participation->setCurrentRiddle($next->getRiddleOrder() ?? 0);
                $this->createPlay($participation, $next);
            } else {
                $participation->setParticipationStatus(ParticipationStatus::FINISHED);
                $participation->setLastTimeCheckpoint(null);
            }
        }

        $this->entityManager->flush();

        return $this->result($correct, $participation);
    }

    private function riddlePoints(Play $play, Riddle $riddle): int
    {
        $penalty = (($play->getAttempts() ?? 1) - 1) * ($riddle->getMalus() ?? 0);
        $countedSeconds = max(self::MAX_POINTS_IN_MINIMUM_TIME, ($play->getRiddleTime() ?? 0) + $penalty);

        return intdiv(self::MAX_POINTS_PER_RIDDLE * self::MAX_POINTS_IN_MINIMUM_TIME, $countedSeconds);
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
