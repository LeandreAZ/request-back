<?php

namespace App\EventListener;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * A player who logs in to the back becomes a designer too, and a designer who logs in to the front becomes a player too.
 */
#[AsEventListener]
final readonly class AddMissingRoleOnLogin
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function __invoke(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        // "login": API login of the front, "main": web pages of the back
        $role = match ($event->getFirewallName()) {
            'login' => 'ROLE_USER',
            'main' => 'ROLE_DESIGNER',
            default => null,
        };

        // the user is already loaded by the login: the check costs no query, and nothing is written when the role is there
        if ($user instanceof User && null !== $role && $user->addRole($role)) {
            $this->entityManager->flush();
        }
    }
}
