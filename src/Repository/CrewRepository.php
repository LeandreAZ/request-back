<?php

namespace App\Repository;

use App\Entity\Crew;
use App\Entity\Hunt;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Crew>
 */
class CrewRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Crew::class);
    }

    /**
     * @return list<Crew>
     */
    public function findByHunt(Hunt $hunt): array
    {
        return $this->createQueryBuilder('c')
            ->innerJoin('c.competes', 'x')
            ->leftJoin('c.joins', 'j')->addSelect('j')
            ->leftJoin('j.participant', 'p')->addSelect('p')
            ->andWhere('x.hunt = :hunt')
            ->setParameter('hunt', $hunt)
            ->orderBy('c.label', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOneByMemberAndHunt(User $member, Hunt $hunt): ?Crew
    {
        return $this->createQueryBuilder('c')
            ->innerJoin('c.competes', 'x')
            ->innerJoin('c.joins', 'j')
            ->andWhere('x.hunt = :hunt')
            ->andWhere('j.participant = :member')
            ->setParameter('hunt', $hunt)
            ->setParameter('member', $member)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * équipes du joueur pour plusieurs chasses, en une seule requête, indexées par l'id de la chasse.
     *
     * @param list<Hunt> $hunts
     *
     * @return array<int, Crew>
     */
    public function findByMemberForHunts(User $member, array $hunts): array
    {
        if ([] === $hunts) {
            return [];
        }

        /** @var list<array{0: Crew, huntId: int}> $rows */
        $rows = $this->createQueryBuilder('c')
            ->addSelect('IDENTITY(x.hunt) AS huntId')
            ->innerJoin('c.competes', 'x')
            ->innerJoin('c.joins', 'j')
            ->andWhere('x.hunt IN (:hunts)')
            ->andWhere('j.participant = :member')
            ->setParameter('hunts', $hunts)
            ->setParameter('member', $member)
            ->getQuery()
            ->getResult();

        $crews = [];
        foreach ($rows as $row) {
            $crews[(int) $row['huntId']] = $row[0];
        }

        return $crews;
    }

    public function isLabelTaken(string $label, Hunt $hunt, ?Crew $except = null): bool
    {
        $qb = $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->innerJoin('c.competes', 'x')
            ->andWhere('x.hunt = :hunt')
            ->andWhere('LOWER(c.label) = :label')
            ->setParameter('hunt', $hunt)
            ->setParameter('label', mb_strtolower(trim($label)));

        if (null !== $except) {
            $qb->andWhere('c != :except')->setParameter('except', $except);
        }

        return $qb->getQuery()->getSingleScalarResult() > 0;
    }

    public function findOneByIdAndHunt(int $id, Hunt $hunt): ?Crew
    {
        return $this->createQueryBuilder('c')
            ->innerJoin('c.competes', 'x')
            ->andWhere('c.id = :id')
            ->andWhere('x.hunt = :hunt')
            ->setParameter('id', $id)
            ->setParameter('hunt', $hunt)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
