<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Crew;
use App\Entity\Hunt;
use App\Entity\Team;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Repository\CrewRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Supprime un utilisateur en gardant les données cohérentes : le rôle de fondateur
 * de ses équipes passe à un autre membre, et le score des équipes de joueurs est recalculé.
 */
final readonly class UserDeletion
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CrewRepository $crewRepository,
        private CrewScoreCalculator $crewScoreCalculator,
    ) {
    }

    /**
     * équipes de conception qui empêchent la suppression : l'utilisateur en est le seul membre
     * et elles ont encore des chasses (supprimer l'équipe supprimerait ces chasses).
     *
     * @return list<Team>
     */
    public function blockingTeams(User $user): array
    {
        return array_values(array_filter(
            $user->getFoundedTeams()->toArray(),
            fn (Team $team) => [] === self::otherMembers($team->getMembers(), $user) && !$team->getHunts()->isEmpty(),
        ));
    }

    public function delete(User $user): void
    {
        if ([] !== $this->blockingTeams($user)) {
            throw new \LogicException('This user is the only member of a design team that still has hunts.');
        }

        // équipes de joueurs dont le score dépend d'une chasse terminée par l'utilisateur
        /** @var list<array{Crew, Hunt}> $crewsToRefresh */
        $crewsToRefresh = [];
        foreach ($user->getParticipations() as $participation) {
            $hunt = $participation->getHunt();
            if (null === $hunt || $hunt->getIsIndividual() || ParticipationStatus::FINISHED !== $participation->getParticipationStatus()) {
                continue;
            }
            $crew = $this->crewRepository->findOneByMemberAndHunt($user, $hunt);
            if (null !== $crew) {
                $crewsToRefresh[] = [$crew, $hunt];
            }
        }

        foreach ($user->getFoundedTeams()->toArray() as $team) {
            $others = self::otherMembers($team->getMembers(), $user);
            if ([] === $others) {
                $this->entityManager->remove($team);
            } else {
                $team->setFounder($others[array_rand($others)]);
            }
        }

        $removedCrews = [];
        foreach ($user->getFoundedCrews()->toArray() as $crew) {
            $others = self::otherMembers($crew->getMembers(), $user);
            if ([] === $others) {
                $this->entityManager->remove($crew);
                $removedCrews[] = $crew;
            } else {
                $crew->setFounder($others[array_rand($others)]);
            }
        }

        $this->entityManager->remove($user);
        $this->entityManager->flush();

        // le score se recalcule sans l'utilisateur, une fois ses participations supprimées
        foreach ($crewsToRefresh as [$crew, $hunt]) {
            if (!\in_array($crew, $removedCrews, true)) {
                $this->crewScoreCalculator->refreshCrew($crew, $hunt);
            }
        }
        $this->entityManager->flush();
    }

    /**
     * @param list<User> $members
     *
     * @return list<User>
     */
    private static function otherMembers(array $members, User $user): array
    {
        return array_values(array_filter($members, fn (User $member) => $member !== $user));
    }
}
