<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\CrewView;
use App\Dto\UpdateCrewInput;
use App\Repository\CrewRepository;
use App\Repository\ParticipateRepository;
use App\Service\FounderCrew;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * @implements ProcessorInterface<UpdateCrewInput, CrewView>
 */
final readonly class UpdateCrewProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private FounderCrew $founderCrew,
        private UserPasswordHasherInterface $passwordHasher,
        private CrewRepository $crewRepository,
        private ParticipateRepository $participateRepository,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): CrewView
    {
        [$crew, $hunt, $founder] = $this->founderCrew->get((int) $uriVariables['huntId']);

        if (null !== $data->label) {
            if ($this->crewRepository->isLabelTaken($data->label, $hunt, $crew)) {
                throw new ConflictHttpException('A crew with this name already exists for this hunt.');
            }
            $crew->setLabel(trim($data->label));
        }

        if (null !== $data->password) {
            $crew->setPassword($this->passwordHasher->hashPassword($crew, $data->password));
        }

        $this->entityManager->flush();

        return CrewView::fromCrew($crew, $hunt, $founder, $this->participateRepository->hasCrewStarted($crew, $hunt));
    }
}
