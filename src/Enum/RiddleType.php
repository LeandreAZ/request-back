<?php

namespace App\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum RiddleType: string implements TranslatableInterface
{
    case TEXT = 'text';
    case MULTIPLE_CHOICE = 'multiple_choice';
    case QR_CODE = 'qr_code';
    case GPS = 'gps';

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans('riddle_type.'.$this->value, locale: $locale);
    }

    public function hasPenalty(): bool
    {
        return match ($this) {
            self::TEXT, self::MULTIPLE_CHOICE => true,
            self::QR_CODE, self::GPS => false,
        };
    }
}
