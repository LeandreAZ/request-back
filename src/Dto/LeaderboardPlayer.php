<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Serializer\Attribute\Groups;

final class LeaderboardPlayer
{
    public function __construct(
        #[Groups(['leaderboard:read'])]
        public readonly string $firstName,
        #[Groups(['leaderboard:read'])]
        public readonly string $lastName,
    ) {
    }
}
