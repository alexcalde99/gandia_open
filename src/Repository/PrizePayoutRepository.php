<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PrizePayout;
use App\Entity\Tournament;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PrizePayout>
 */
class PrizePayoutRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PrizePayout::class);
    }

    /**
     * @return PrizePayout[]
     */
    public function findByTournamentOrderedByPosition(Tournament $tournament): array
    {
        return $this->findBy(['tournament' => $tournament], ['position' => 'ASC']);
    }
}
