<?php

namespace App\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum HuntDifficulty: string implements TranslatableInterface
{
    case EASY = 'easy';
    case MEDIUM = 'medium';
    case HARD = 'hard';

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans('hunt_difficulty.'.$this->value, locale: $locale);
    }
}
