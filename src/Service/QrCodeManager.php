<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Riddle;
use App\Enum\RiddleType;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Exception\ValidationException;
use Endroid\QrCode\Writer\SvgWriter;
use Random\RandomException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

final readonly class QrCodeManager
{
    private const string PUBLIC_PREFIX = '/uploads/';
    private const string FOLDER = 'qr-codes';

    public function __construct(
        #[Autowire('%kernel.project_dir%/public')]
        private string $publicDir,
        private Filesystem $filesystem,
    ) {
    }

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

    /**
     * @throws ValidationException|RandomException
     */
    public function sync(Riddle $riddle): void
    {
        $solution = trim((string) $riddle->getSolution());

        if (RiddleType::QR_CODE !== $riddle->getType() || '' === $solution) {
            $this->remove($riddle);
            $riddle->setQrCode(null);

            return;
        }

        $path = self::PUBLIC_PREFIX.self::FOLDER.'/'.bin2hex(random_bytes(8)).'.svg';

        $this->filesystem->dumpFile($this->publicDir.$path, $this->render($solution));
        $this->remove($riddle);
        $riddle->setQrCode($path);
    }

    public function remove(Riddle $riddle): void
    {
        $path = $riddle->getQrCode();
        if (null === $path || !str_starts_with($path, self::PUBLIC_PREFIX) || str_contains($path, '..')) {
            return;
        }

        $this->filesystem->remove($this->publicDir.$path);
    }

    public function removeAll(): void
    {
        $this->filesystem->remove($this->publicDir.self::PUBLIC_PREFIX.self::FOLDER);
    }
}
