<?php

namespace App\Security\Voter;

use App\Entity\Hunt;
use App\Entity\Riddle;
use App\Entity\Team;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Un concepteur ne gère que les équipes dont il est membre, et les chasses et énigmes de ces équipes.
 *
 * @extends Voter<string, Team|Hunt|Riddle>
 */
final class TeamMemberVoter extends Voter
{
    public const MANAGE = 'STUDIO_MANAGE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::MANAGE === $attribute
            && ($subject instanceof Team || $subject instanceof Hunt || $subject instanceof Riddle);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User || !\in_array('ROLE_DESIGNER', $user->getRoles(), true)) {
            return false;
        }

        $team = match (true) {
            $subject instanceof Team => $subject,
            $subject instanceof Hunt => $subject->getTeam(),
            $subject instanceof Riddle => $subject->getHunt()?->getTeam(),
        };

        return null !== $team && \in_array($user, $team->getMembers(), true);
    }
}
