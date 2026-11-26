<?php

namespace App\Repository;

use App\Entity\Compete;
use App\Entity\Crew;
use App\Entity\Hunt;
use App\Entity\Join;
use App\Entity\Participate;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Participate>
 */
class ParticipateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Participate::class);
    }

    /**
     * @return list<Participate>
     */
    public function findLeaderboard(int $huntId, int $limit = 50): array
    {
        return $this->createQueryBuilder('p')
            ->addSelect('u')
            ->join('p.participant', 'u')
            ->andWhere('p.hunt = :hunt')
            ->andWhere('p.participationStatus = :finished')
            ->setParameter('hunt', $huntId)
            ->setParameter('finished', ParticipationStatus::FINISHED)
            ->orderBy('p.score', 'ASC')
            ->addOrderBy('p.currentMalus', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * participations du joueur avec leur chasse chargée dans la même requête.
     *
     * @return list<Participate>
     */
    public function findByParticipantWithHunt(User $participant): array
    {
        return $this->createQueryBuilder('p')
            ->addSelect('h')
            ->innerJoin('p.hunt', 'h')
            ->andWhere('p.participant = :participant')
            ->setParameter('participant', $participant)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<Participate>
     */
    public function findAllWithParticipantAndHunt(): array
    {
        return $this->createQueryBuilder('p')
            ->addSelect('u', 'h')
            ->innerJoin('p.participant', 'u')
            ->innerJoin('p.hunt', 'h')
            ->orderBy('h.id', 'ASC')
            ->addOrderBy('p.score', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function hasCrewStarted(Crew $crew, Hunt $hunt): bool
    {
        $participation = $this->getEntityManager()
            ->createQuery(
                'SELECT p
                 FROM App\Entity\Participate p
                 WHERE p.hunt = :hunt
                 AND EXISTS (
                     SELECT j FROM App\Entity\Join j
                     WHERE j.crew = :crew AND j.participant = p.participant
                 )'
            )
            ->setParameter('hunt', $hunt)
            ->setParameter('crew', $crew)
            ->setMaxResults(1)
            ->getOneOrNullResult();

        return null !== $participation;
    }

    /**
     * @return list<Participate>
     */
    public function findFinishedByCrew(Crew $crew, Hunt $hunt): array
    {
        return $this->getEntityManager()
            ->createQuery(
                'SELECT p
                 FROM App\Entity\Participate p
                 WHERE p.hunt = :hunt
                 AND p.participationStatus = :finished
                 AND EXISTS (
                     SELECT j FROM App\Entity\Join j
                     WHERE j.crew = :crew AND j.participant = p.participant
                 )'
            )
            ->setParameter('hunt', $hunt)
            ->setParameter('crew', $crew)
            ->setParameter('finished', ParticipationStatus::FINISHED)
            ->getResult();
    }

    /**
     * @return list<int>
     */
    public function findStartedCrewIds(Hunt $hunt): array
    {
        $rows = $this->createQueryBuilder('p')
            ->select('DISTINCT IDENTITY(j.crew)')
            ->innerJoin(Join::class, 'j', 'WITH', 'j.participant = p.participant')
            ->innerJoin(Compete::class, 'c', 'WITH', 'c.crew = j.crew')
            ->andWhere('p.hunt = :hunt')
            ->andWhere('c.hunt = :hunt')
            ->setParameter('hunt', $hunt)
            ->getQuery()
            ->getSingleColumnResult();

        $crewIds = [];
        foreach ($rows as $crewId) {
            $crewIds[] = (int) $crewId;
        }

        return $crewIds;
    }
}
