<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class JoinCrewInput
{
    #[Assert\NotBlank(message: 'Le mot de passe de l\'équipe est obligatoire.')]
    public ?string $password = null;
}
