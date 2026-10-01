<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Serializer\Attribute\Groups;

final class LeaderboardEntry
{
    public function __construct(
        #[Groups(['leaderboard:read'])]
        public readonly int $rank,
        #[Groups(['leaderboard:read'])]
        public readonly LeaderboardPlayer $player,
        #[Groups(['leaderboard:read'])]
        public readonly int $score,
        #[Groups(['leaderboard:read'])]
        public readonly int $time,
        #[Groups(['leaderboard:read'])]
        public readonly int $malus,
    ) {
    }
}
