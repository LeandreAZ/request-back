<?php

namespace App\Enum;

enum RiddleType: string
{
    case TEXT = 'text';
    case MCQ = 'mcq';
    case QR = 'qr';
    case GPS = 'gps';
}
