<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Service\FounderCrew;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * @implements ProcessorInterface<null, null>
 */
final readonly class RemoveCrewMemberProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private FounderCrew $founderCrew,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        [$crew, , $founder] = $this->founderCrew->get((int) $uriVariables['huntId']);

        if ($founder->getId() === (int) $uriVariables['userId']) {
            throw new UnprocessableEntityHttpException('The founder cannot remove himself: leave the crew instead.');
        }

        foreach ($crew->getJoins() as $join) {
            if ($join->getParticipant()?->getId() === (int) $uriVariables['userId']) {
                $crew->removeJoin($join);
                $this->entityManager->remove($join);
                $this->entityManager->flush();

                return null;
            }
        }

        throw new NotFoundHttpException('This player is not a member of your crew.');
    }
}
