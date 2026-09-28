<?php

namespace App\Enum;

enum ParticipationStatus: string
{
    case IN_PROGRESS = 'in_progress';
    case FINISHED = 'finished';
    case PAUSED = 'paused';
}
