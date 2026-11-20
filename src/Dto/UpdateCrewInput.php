<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class UpdateCrewInput
{
    #[Assert\NotBlank(message: 'Le nom de l\'équipe ne peut pas être vide.', allowNull: true)]
    #[Assert\Length(max: 50, maxMessage: 'Le nom de l\'équipe ne doit pas dépasser {{ limit }} caractères.')]
    public ?string $label = null;

    #[Assert\Length(
        min: 4,
        max: 50,
        minMessage: 'Le code doit contenir au moins {{ limit }} caractères.',
        maxMessage: 'Le code ne doit pas dépasser {{ limit }} caractères.')]
    #[Assert\Regex(
        pattern: '/^\s|\s$/',
        message: 'Le code ne doit pas commencer ni finir par un espace.',
        match: false,
    )]
    public ?string $password = null;
}
