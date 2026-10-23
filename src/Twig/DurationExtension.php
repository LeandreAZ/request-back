<?php

namespace App\Twig;

use Twig\Attribute\AsTwigFilter;

/**
 * Affiche une durée stockée en secondes de façon lisible (« 1 h 30 min », « 45 s »).
 */
class DurationExtension
{
    #[AsTwigFilter('duration')]
    public static function format(?int $seconds): string
    {
        if (null === $seconds) {
            return '';
        }

        $parts = array_filter([
            'h' => intdiv($seconds, 3600),
            'min' => intdiv($seconds % 3600, 60),
            's' => $seconds % 60,
        ]);

        if ([] === $parts) {
            return '0 s';
        }

        return implode(' ', array_map(fn (string $unit, int $value) => $value.' '.$unit, array_keys($parts), $parts));
    }
}
