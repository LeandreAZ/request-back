<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

final class CurrentPlayer
{
    public function __construct(
        private readonly Security $security,
    ) {
    }

    public function get(): User
    {
        $user = $this->security->getUser();
        if ($user instanceof User) {
            return $user;
        }

        throw new UnauthorizedHttpException('Bearer', 'Authentication required.');
    }
}
