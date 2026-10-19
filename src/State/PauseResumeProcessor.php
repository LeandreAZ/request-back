<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Participate;
use App\Enum\ParticipationStatus;
use App\Repository\PlayRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * @implements ProcessorInterface<Participate, Participate>
 */
final class PauseResumeProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly PlayRepository $playRepository,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Participate
    {
        $previous = $context['previous_data'] ?? null;
        \assert($previous instanceof Participate);

        $from = $previous->getParticipationStatus();
        $to = $data->getParticipationStatus();
        $now = new \DateTimeImmutable();

        if ($from === $to) {
            return $data;
        }

        if (ParticipationStatus::IN_PROGRESS === $from && ParticipationStatus::PAUSED === $to) {
            $elapsed = $data->addElapsedTime($now);
            $this->playRepository->findCurrentPlay($data)?->addRiddleTime($elapsed);
            $data->setLastTimeCheckpoint(null);
        } elseif (ParticipationStatus::PAUSED === $from && ParticipationStatus::IN_PROGRESS === $to) {
            $data->setLastTimeCheckpoint($now);
        } else {
            throw new UnprocessableEntityHttpException('Only pause and resume are allowed.');
        }

        $this->entityManager->flush();

        return $data;
    }
}
