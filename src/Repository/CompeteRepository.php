<?php

namespace App\Repository;

use App\Entity\Compete;
use App\Entity\Hunt;
use App\Enum\ParticipationStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Compete>
 */
class CompeteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Compete::class);
    }

    /**
     * @return list<Compete>
     */
    public function findLeaderboard(Hunt $hunt): array
    {
        return $this->getEntityManager()
            ->createQuery(
                'SELECT x, c
                 FROM App\Entity\Compete x
                 JOIN x.crew c
                 WHERE x.hunt = :hunt
                 AND EXISTS (
                     SELECT p FROM App\Entity\Participate p, App\Entity\Join j
                     WHERE j.crew = c AND p.participant = j.participant
                     AND p.hunt = :hunt AND p.participationStatus = :finished
                 )
                 ORDER BY x.crewScore ASC, c.label ASC'
            )
            ->setParameter('hunt', $hunt)
            ->setParameter('finished', ParticipationStatus::FINISHED)
            ->getResult();
    }

    /**
     * toutes les participations d'équipes, avec le nombre de membres et de membres ayant terminé.
     *
     * @return list<array{compete: Compete, members: int, finished: int}>
     */
    public function findAllWithProgress(): array
    {
        $rows = $this->getEntityManager()
            ->createQuery(
                'SELECT x, c, h,
                    (SELECT COUNT(j1.participant) FROM App\Entity\Join j1 WHERE j1.crew = c) AS members,
                    (SELECT COUNT(p.participant) FROM App\Entity\Participate p, App\Entity\Join j2
                     WHERE j2.crew = c AND p.participant = j2.participant
                     AND p.hunt = h AND p.participationStatus = :finished) AS finished
                 FROM App\Entity\Compete x
                 JOIN x.crew c
                 JOIN x.hunt h
                 ORDER BY h.label ASC, x.crewScore ASC, c.label ASC'
            )
            ->setParameter('finished', ParticipationStatus::FINISHED)
            ->getResult();

        return array_map(fn (array $row) => [
            'compete' => $row[0],
            'members' => (int) $row['members'],
            'finished' => (int) $row['finished'],
        ], $rows);
    }
}
