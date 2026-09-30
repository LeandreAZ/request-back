<?php

namespace App\Dto;

use Symfony\Component\Serializer\Attribute\Groups;

final class AnswerInput
{
    #[Groups(['answer:write'])]
    public ?string $answer = null;

    #[Groups(['answer:write'])]
    public ?int $choiceId = null;

    #[Groups(['answer:write'])]
    public ?float $latitude = null;

    #[Groups(['answer:write'])]
    public ?float $longitude = null;
}
