<?php

namespace App\Dto;

use Symfony\Component\Serializer\Attribute\Groups;

final class AnswerResult
{
    public function __construct(
        #[Groups(['answer:read'])]
        public readonly bool $correct,
        #[Groups(['answer:read'])]
        public readonly string $participationStatus,
        #[Groups(['answer:read'])]
        public readonly int $score,
        #[Groups(['answer:read'])]
        public readonly int $currentRiddle,
        #[Groups(['answer:read'])]
        public readonly int $currentTime,
        #[Groups(['answer:read'])]
        public readonly int $currentMalus,
    ) {
    }
}
