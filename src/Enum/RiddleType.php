<?php

namespace App\Enum;

enum RiddleType: string
{
    case TEXT = 'text';
    case MULTIPLE_CHOICE = 'multiple_choice';
    case QR_CODE = 'qr_code';
    case GPS = 'gps';
}
