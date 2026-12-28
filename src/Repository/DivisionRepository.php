<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Division;
use App\Entity\Tournament;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Division>
 */
class DivisionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Division::class);
    }

    /**
     * @return Division[]
     */
    public function findByTournamentOrdered(Tournament $tournament): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.tournament = :tournament')
            ->setParameter('tournament', $tournament)
            ->orderBy('d.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOneByTournamentAndName(Tournament $tournament, string $name): ?Division
    {
        return $this->findOneBy(['tournament' => $tournament, 'name' => $name]);
    }
}
