<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Team;
use App\Entity\User;
use App\Repository\TeamRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Équipe de conception sur laquelle le concepteur travaille dans le Studio, gardée en session.
 */
final readonly class ActiveTeam
{
    private const SESSION_KEY = 'studio.active_team';

    public function __construct(
        private RequestStack $requestStack,
        private Security $security,
        private TeamRepository $teamRepository,
    ) {
    }

    /**
     * équipe active ; si aucune n'est choisie (ou plus valable), la première équipe du concepteur.
     */
    public function get(): ?Team
    {
        $teams = $this->teams();
        if ([] === $teams) {
            return null;
        }

        $session = $this->requestStack->getSession();
        $id = $session->get(self::SESSION_KEY);
        foreach ($teams as $team) {
            if ($team->getId() === $id) {
                return $team;
            }
        }

        // équipe en session supprimée, ou concepteur retiré de l'équipe : on repart de la première
        $session->set(self::SESSION_KEY, $teams[0]->getId());

        return $teams[0];
    }

    public function set(Team $team): void
    {
        if (!\in_array($team, $this->teams(), true)) {
            throw new \LogicException('The designer does not belong to this team.');
        }

        $this->requestStack->getSession()->set(self::SESSION_KEY, $team->getId());
    }

    /**
     * @return list<Team>
     */
    public function teams(): array
    {
        $user = $this->security->getUser();

        return $user instanceof User ? $this->teamRepository->findByMember($user) : [];
    }
}
