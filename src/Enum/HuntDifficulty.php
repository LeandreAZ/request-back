<?php

namespace App\Enum;

use Symfony\Contracts\Translation\TranslatorInterface;

enum HuntDifficulty: string
{
    case EASY = 'easy';
    case MEDIUM = 'medium';
    case HARD = 'hard';

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans('hunt_difficulty.'.$this->value, locale: $locale);
    }
}
