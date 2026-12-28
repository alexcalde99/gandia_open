<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\MatchSet;
use App\Entity\TennisMatch;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<MatchSet>
 */
class MatchSetRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MatchSet::class);
    }

    /**
     * @return MatchSet[]
     */
    public function findByMatchOrdered(TennisMatch $match): array
    {
        return $this->findBy(['match' => $match], ['setNumber' => 'ASC']);
    }
}
