<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class CurrentPlayer
{
    public function __construct(
        private readonly Security $security,
        private readonly UserRepository $userRepository,
        #[Autowire('%kernel.environment%')]
        private readonly string $environment,
    ) {
    }

    public function get(): User
    {
        $user = $this->security->getUser();
        if ($user instanceof User) {
            return $user;
        }

        // supprimer ce bloc de code ci-dessous
        // temporairement présent tant que le jeton JWT n'a pas été implémenté
        if ('dev' === $this->environment) {
            $fallback = $this->userRepository->findOneBy([], ['id' => 'ASC']);
            if (null !== $fallback) {
                return $fallback;
            }
        }

        throw new AccessDeniedHttpException('Authentication required.');
    }
}
