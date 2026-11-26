<?php

namespace App\Repository;

use App\Entity\Hunt;
use App\Entity\Team;
use App\Entity\User;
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

    /**
     * @return list<array{hunt: Hunt, riddles: int, players: int, locked: bool}>
     */
    public function findByTeamWithCounts(Team $team): array
    {
        $rows = $this->getEntityManager()
            ->createQuery(
                'SELECT h,
                    (SELECT COUNT(r.id) FROM App\Entity\Riddle r WHERE r.hunt = h) AS riddles,
                    (SELECT COUNT(p.participant) FROM App\Entity\Participate p WHERE p.hunt = h) AS players,
                    CASE WHEN EXISTS (SELECT p2 FROM App\Entity\Participate p2 WHERE p2.hunt = h)
                           OR EXISTS (SELECT c FROM App\Entity\Compete c WHERE c.hunt = h)
                         THEN true ELSE false END AS locked
                 FROM App\Entity\Hunt h
                 WHERE h.team = :team
                 ORDER BY h.dateStart DESC, h.id ASC'
            )
            ->setParameter('team', $team)
            ->getResult();

        return array_map(fn (array $row) => [
            'hunt' => $row[0],
            'riddles' => (int) $row['riddles'],
            'players' => (int) $row['players'],
            'locked' => (bool) $row['locked'],
        ], $rows);
    }

    /**
     * @return list<array{hunt: Hunt, riddles: int}>
     */
    public function findDesignedBy(User $user): array
    {
        $rows = $this->getEntityManager()
            ->createQuery(
                'SELECT h, t,
                    (SELECT COUNT(r.id) FROM App\Entity\Riddle r WHERE r.hunt = h) AS riddles
                 FROM App\Entity\Hunt h
                 JOIN h.team t
                 JOIN t.belongs b WITH b.participant = :user
                 ORDER BY t.label ASC, h.dateStart DESC, h.id ASC'
            )
            ->setParameter('user', $user)
            ->getResult();

        return array_map(fn (array $row) => [
            'hunt' => $row[0],
            'riddles' => (int) $row['riddles'],
        ], $rows);
    }

    public function findWithRiddles(int $id): ?Hunt
    {
        return $this->createQueryBuilder('h')
            ->addSelect('t', 'r')
            ->innerJoin('h.team', 't')
            ->leftJoin('h.riddles', 'r')
            ->andWhere('h.id = :id')
            ->setParameter('id', $id)
            ->orderBy('r.riddleOrder', 'ASC')
            ->getQuery()
            ->getOneOrNullResult();
    }
}
