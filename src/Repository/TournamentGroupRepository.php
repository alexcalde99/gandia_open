<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Division;
use App\Entity\Tournament;
use App\Entity\TournamentGroup;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TournamentGroup>
 */
class TournamentGroupRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TournamentGroup::class);
    }

    /**
     * @return TournamentGroup[]
     */
    public function findByDivisionOrdered(Division $division): array
    {
        return $this->createQueryBuilder('g')
            ->andWhere('g.division = :division')
            ->setParameter('division', $division)
            ->orderBy('g.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return TournamentGroup[]
     */
    public function findByTournament(Tournament $tournament): array
    {
        return $this->createQueryBuilder('g')
            ->addSelect('d')
            ->innerJoin('g.division', 'd')
            ->andWhere('d.tournament = :tournament')
            ->setParameter('tournament', $tournament)
            ->orderBy('d.name', 'ASC')
            ->addOrderBy('g.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOneByDivisionAndCode(Division $division, string $code): ?TournamentGroup
    {
        return $this->findOneBy(['division' => $division, 'code' => $code]);
    }
}
