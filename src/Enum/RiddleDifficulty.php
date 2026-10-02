<?php

namespace App\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum RiddleDifficulty: string implements TranslatableInterface
{
    case EASY = 'easy';
    case intermediate = 'intermediate';
    case HARD = 'hard';

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans('riddle_difficulty.'.$this->value, locale: $locale);
    }
}
