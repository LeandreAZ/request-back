<?php

declare(strict_types=1);

namespace App\Service;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Exception\ValidationException;
use Endroid\QrCode\Writer\SvgWriter;

final readonly class QrCodeManager
{
    /**
     * @throws ValidationException
     */
    public function render(string $text): string
    {
        $builder = new Builder(
            writer: new SvgWriter(),
            data: $text,
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 300,
            margin: 10,
        );

        $qrCode = $builder->build();

        return $qrCode->getString();
    }
}
