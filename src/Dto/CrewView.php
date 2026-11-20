<?php

declare(strict_types=1);

namespace App\Dto;

use App\Entity\Crew;
use App\Entity\Hunt;
use App\Entity\User;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class CrewView
{
    /**
     * @param list<CrewMember> $members
     */
    public function __construct(
        #[Groups(['crew:read'])]
        public int $id,
        #[Groups(['crew:read'])]
        public string $label,
        #[Groups(['crew:read'])]
        public CrewMember $founder,
        #[Groups(['crew:read'])]
        public array $members,
        #[Groups(['crew:read'])]
        public int $placesLeft,
        #[Groups(['crew:read'])]
        public bool $isFounder,
        #[Groups(['crew:read'])]
        public bool $isLocked,
    ) {
    }

    public static function fromCrew(Crew $crew, Hunt $hunt, User $viewer, bool $isLocked): self
    {
        $members = [];
        foreach ($crew->getJoins() as $join) {
            $members[] = CrewMember::fromUser($join->getParticipant());
        }

        return new self(
            id: (int) $crew->getId(),
            label: (string) $crew->getLabel(),
            founder: CrewMember::fromUser($crew->getFounder()),
            members: $members,
            placesLeft: max(0, $hunt->getNbMaxParticipants() - \count($members)),
            isFounder: $crew->getFounder() === $viewer,
            isLocked: $isLocked,
        );
    }
}
