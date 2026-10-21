<?php

namespace App\Repository;

use App\Entity\Hunt;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Hunt>
 */
class HuntRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Hunt::class);
    }

    /**
     * @return Hunt[]
     */
    public function findAllOrderedByTitle(): array
    {
        $qb = $this->createQueryBuilder('h')
            ->orderBy('h.label', 'ASC');
        $query = $qb->getQuery();

        return $query->getResult();
    }

    public function findPlayable(int $id, \DateTimeImmutable $now): ?Hunt
    {
        return $this->createQueryBuilder('h')
            ->andWhere('h.id = :id')
            ->andWhere('h.available = true')
            ->andWhere('h.dateEnd >= :now')
            ->setParameter('id', $id)
            ->setParameter('now', $now)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
