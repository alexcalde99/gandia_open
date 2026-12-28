<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Division;
use App\Entity\TennisMatch;
use App\Entity\Tournament;
use App\Entity\TournamentGroup;
use App\Enum\MatchPhase;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TennisMatch>
 */
class TennisMatchRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TennisMatch::class);
    }

    /**
     * @return TennisMatch[]
     */
    public function findByDivisionOrdered(Division $division): array
    {
        return $this->createQueryBuilder('m')
            ->addSelect('m1', 'm2')
            ->leftJoin('m.player1', 'm1')
            ->leftJoin('m.player2', 'm2')
            ->andWhere('m.division = :division')
            ->setParameter('division', $division)
            ->orderBy('m.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return TennisMatch[]
     */
    /**
     * @return TennisMatch[]
     */
    public function findByTournamentOrdered(Tournament $tournament): array
    {
        return $this->createQueryBuilder('m')
            ->addSelect('m1', 'm2')
            ->leftJoin('m.player1', 'm1')
            ->leftJoin('m.player2', 'm2')
            ->andWhere('m.tournament = :tournament')
            ->setParameter('tournament', $tournament)
            ->orderBy('m.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByGroup(TournamentGroup $group): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.group = :group')
            ->setParameter('group', $group)
            ->orderBy('m.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return TennisMatch[]
     */
    public function findByTournamentAndPhase(Tournament $tournament, MatchPhase $phase): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.tournament = :tournament')
            ->andWhere('m.phase = :phase')
            ->setParameter('tournament', $tournament)
            ->setParameter('phase', $phase)
            ->orderBy('m.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
