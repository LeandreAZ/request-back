<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\CrewView;
use App\Dto\TransferFounderInput;
use App\Repository\ParticipateRepository;
use App\Service\FounderCrew;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * @implements ProcessorInterface<TransferFounderInput, CrewView>
 */
final readonly class TransferFounderProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private FounderCrew $founderCrew,
        private ParticipateRepository $participateRepository,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): CrewView
    {
        [$crew, $hunt, $founder] = $this->founderCrew->get((int) $uriVariables['huntId']);

        if ($founder->getId() === $data->userId) {
            throw new UnprocessableEntityHttpException('You are already the founder of this crew.');
        }

        foreach ($crew->getJoins() as $join) {
            $member = $join->getParticipant();
            if (null !== $member && $member->getId() === $data->userId) {
                $crew->setFounder($member);
                $this->entityManager->flush();

                return CrewView::fromCrew($crew, $hunt, $founder, $this->participateRepository->hasCrewStarted($crew, $hunt));
            }
        }

        throw new NotFoundHttpException('This player is not a member of your crew.');
    }
}
