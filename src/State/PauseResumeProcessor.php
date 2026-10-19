<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Participate;
use App\Enum\ParticipationStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * @implements ProcessorInterface<Participate, Participate>
 */
final readonly class PauseResumeProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Participate
    {
        $previous = $context['previous_data'] ?? null;
        \assert($previous instanceof Participate);

        $from = $previous->getParticipationStatus();
        $to = $data->getParticipationStatus();

        if ($from === $to) {
            return $data;
        }

        $isPause = ParticipationStatus::IN_PROGRESS === $from && ParticipationStatus::PAUSED === $to;
        $isResume = ParticipationStatus::PAUSED === $from && ParticipationStatus::IN_PROGRESS === $to;

        if (!$isPause && !$isResume) {
            throw new UnprocessableEntityHttpException('Only pause and resume are allowed.');
        }

        if ($isPause && $data->isRiddleRunning()) {
            throw new ConflictHttpException('Pause is only allowed between two riddles.');
        }

        $this->entityManager->flush();

        return $data;
    }
}
