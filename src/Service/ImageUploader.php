<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Enregistre les images envoyées depuis le Studio dans public/uploads et renvoie leur chemin public
 * (même format que les images des fixtures, par exemple « /uploads/hunts/a1b2.jpg »).
 */
final readonly class ImageUploader
{
    private const PUBLIC_PREFIX = '/uploads/';

    public function __construct(
        #[Autowire('%kernel.project_dir%/public')]
        private string $publicDir,
        private Filesystem $filesystem,
    ) {
    }

    public function store(UploadedFile $file, string $folder): string
    {
        $name = bin2hex(random_bytes(8)).'.'.($file->guessExtension() ?? 'bin');
        $file->move($this->publicDir.self::PUBLIC_PREFIX.$folder, $name);

        return self::PUBLIC_PREFIX.$folder.'/'.$name;
    }

    /**
     * supprime une image envoyée ; les images fournies avec l'application (fixtures) ne sont jamais touchées.
     */
    public function remove(?string $path): void
    {
        if (null === $path || !str_starts_with($path, self::PUBLIC_PREFIX) || str_contains($path, '..')) {
            return;
        }

        $this->filesystem->remove($this->publicDir.$path);
    }
}
