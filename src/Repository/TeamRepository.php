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
}
