<?php

declare(strict_types=1);

namespace App\Dto;

use App\Entity\User;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class CrewMember
{
    public function __construct(
        #[Groups(['crew:read'])]
        public int $id,
        #[Groups(['crew:read'])]
        public string $firstName,
        #[Groups(['crew:read'])]
        public string $lastName,
    ) {
    }

    public static function fromUser(User $user): self
    {
        return new self((int) $user->getId(), $user->getFirstName() ?? '', $user->getLastName() ?? '');
    }
}
