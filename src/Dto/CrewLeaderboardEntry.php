<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Serializer\Attribute\Groups;

final readonly class CrewLeaderboardEntry
{
    public function __construct(
        #[Groups(['crew-leaderboard:read'])]
        public int $rank,
        #[Groups(['crew-leaderboard:read'])]
        public int $crewId,
        #[Groups(['crew-leaderboard:read'])]
        public string $label,
        #[Groups(['crew-leaderboard:read'])]
        public int $crewScore,
        #[Groups(['crew-leaderboard:read'])]
        public int $finishedMembers,
        #[Groups(['crew-leaderboard:read'])]
        public int $members,
    ) {
    }
}
