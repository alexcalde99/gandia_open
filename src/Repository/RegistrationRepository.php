<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Player;
use App\Entity\Registration;
use App\Entity\Tournament;
use App\Entity\TournamentGroup;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Registration>
 */
class RegistrationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Registration::class);
    }

    /**
     * @return Registration[]
     */
    public function findByTournament(Tournament $tournament): array
    {
        return $this->createQueryBuilder('r')
            ->addSelect('p')
            ->join('r.player', 'p')
            ->andWhere('r.tournament = :tournament')
            ->setParameter('tournament', $tournament)
            ->orderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Registration[]
     */
    public function findByGroup(TournamentGroup $group): array
    {
        return $this->createQueryBuilder('r')
            ->addSelect('p')
            ->join('r.player', 'p')
            ->andWhere('r.group = :group')
            ->setParameter('group', $group)
            ->orderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOneByTournamentAndPlayer(Tournament $tournament, Player $player): ?Registration
    {
        return $this->findOneBy(['tournament' => $tournament, 'player' => $player]);
    }
}
