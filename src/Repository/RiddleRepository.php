<?php

namespace App\Repository;

use App\Entity\Hunt;
use App\Entity\Riddle;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Riddle>
 */
class RiddleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Riddle::class);
    }

    public function nextOrder(Hunt $hunt): int
    {
        $max = $this->createQueryBuilder('r')
            ->select('MAX(r.riddleOrder)')
            ->where('r.hunt = :hunt')
            ->setParameter('hunt', $hunt)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $max + 1;
    }
}
