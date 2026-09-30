<?php

namespace App\Repository;

use App\Entity\Participate;
use App\Entity\Play;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Play>
 */
class PlayRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Play::class);
    }

    public function findCurrentPlay(Participate $participation): ?Play
    {
        return $this->createQueryBuilder('p')
            ->join('p.riddle', 'r')
            ->andWhere('p.participant = :player')
            ->andWhere('r.hunt = :hunt')
            ->andWhere('r.riddleOrder = :order')
            ->setParameter('player', $participation->getParticipant())
            ->setParameter('hunt', $participation->getHunt())
            ->setParameter('order', $participation->getCurrentRiddle())
            ->getQuery()
            ->getOneOrNullResult();
    }

    //    /**
    //     * @return Play[] Returns an array of Play objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('p.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Play
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
