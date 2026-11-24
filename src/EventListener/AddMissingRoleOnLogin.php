<?php

namespace App\EventListener;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * A player who logs in to the back becomes a designer too.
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

        // only the web pages of the back ("main" firewall) make a designer: the API login of the front gives nothing.
        // The user is already loaded by the login: the check costs no query, and nothing is written when the role is there
        if ('main' === $event->getFirewallName() && $user instanceof User && $user->addRole('ROLE_DESIGNER')) {
            $this->entityManager->flush();
        }
    }
}
