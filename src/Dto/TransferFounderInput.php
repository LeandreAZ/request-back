<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class TransferFounderInput
{
    #[Assert\NotNull(message: 'Le nouveau fondateur est obligatoire.')]
    public ?int $userId = null;
}
