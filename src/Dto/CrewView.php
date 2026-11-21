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
        #[Groups(['crew:read'])]
        public ?string $code,
    ) {
    }

    public static function fromCrew(Crew $crew, Hunt $hunt, User $viewer, bool $isLocked, bool $exposeCode = true): self
    {
        $isMember = $crew->getFounder() === $viewer;
        $members = [];
        foreach ($crew->getJoins() as $join) {
            $member = $join->getParticipant();
            $members[] = CrewMember::fromUser($member);

            if ($member === $viewer) {
                $isMember = true;
            }
        }

        return new self(
            id: (int) $crew->getId(),
            label: (string) $crew->getLabel(),
            founder: CrewMember::fromUser($crew->getFounder()),
            members: $members,
            placesLeft: max(0, $hunt->getNbMaxParticipants() - \count($members)),
            isFounder: $crew->getFounder() === $viewer,
            isLocked: $isLocked,
            code: $exposeCode && $isMember ? $crew->getPassword() : null,
        );
    }
}
