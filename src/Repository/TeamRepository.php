<?php

namespace App\Repository;

use App\Entity\Team;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Team>
 */
class TeamRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Team::class);
    }

    /**
     * équipes de conception dont l'utilisateur est membre, par ordre alphabétique.
     *
     * @return list<Team>
     */
    public function findByMember(User $member): array
    {
        return $this->createQueryBuilder('t')
            ->innerJoin('t.belongs', 'b')
            ->andWhere('b.participant = :member')
            ->setParameter('member', $member)
            ->orderBy('t.label', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<array{team: Team, hunts: int}>
     */
    public function findByMemberWithMembers(User $member): array
    {
        $rows = $this->getEntityManager()
            ->createQuery(
                'SELECT t, b, u,
                    (SELECT COUNT(h.id) FROM App\Entity\Hunt h WHERE h.team = t) AS hunts
                 FROM App\Entity\Team t
                 JOIN t.belongs mine WITH mine.participant = :member
                 LEFT JOIN t.belongs b
                 LEFT JOIN b.participant u
                 ORDER BY t.label ASC, u.lastName ASC, u.firstName ASC'
            )
            ->setParameter('member', $member)
            ->getResult();

        return array_map(fn (array $row) => [
            'team' => $row[0],
            'hunts' => (int) $row['hunts'],
        ], $rows);
    }
}
