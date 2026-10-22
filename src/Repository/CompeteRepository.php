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
}
