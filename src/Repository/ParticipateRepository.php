<?php

namespace App\Repository;

use App\Entity\Participate;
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
            ->orderBy('p.score', 'DESC')
            ->addOrderBy('p.currentTime', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
