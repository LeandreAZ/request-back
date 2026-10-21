<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\CrewView;
use App\Dto\UpdateCrewInput;
use App\Service\FounderCrew;
use Doctrine\ORM\EntityManagerInterface;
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
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): CrewView
    {
        [$crew, $hunt, $founder] = $this->founderCrew->get((int) $uriVariables['huntId']);

        if (null !== $data->label) {
            $crew->setLabel($data->label);
        }

        if (null !== $data->password) {
            $crew->setPassword($this->passwordHasher->hashPassword($crew, $data->password));
        }

        $this->entityManager->flush();

        return CrewView::fromCrew($crew, $hunt, $founder);
    }
}
