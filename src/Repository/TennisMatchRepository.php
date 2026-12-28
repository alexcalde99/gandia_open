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

    /**
     * Partidos de liguilla ordenados por división, grupo y jornada.
     *
     * @return TennisMatch[]
     */
    public function findGroupStageOrdered(?Tournament $tournament = null): array
    {
        $builder = $this->createQueryBuilder('m')
            ->addSelect('m1', 'm2', 'd', 'g')
            ->leftJoin('m.player1', 'm1')
            ->leftJoin('m.player2', 'm2')
            ->leftJoin('m.division', 'd')
            ->leftJoin('m.group', 'g')
            ->andWhere('m.phase = :phase')
            ->setParameter('phase', MatchPhase::GROUP_STAGE)
            ->orderBy('m.id', 'ASC');

        if (null !== $tournament) {
            $builder->andWhere('m.tournament = :tournament')->setParameter('tournament', $tournament);
        }

        $matches = $builder->getQuery()->getResult();

        usort($matches, static fn (TennisMatch $a, TennisMatch $b): int => [
            (int) ($a->getDivision()?->getId()),
            (string) ($a->getGroup()?->getName()),
            self::roundNumber($a->getRoundLabel()),
            (int) $a->getId(),
        ] <=> [
            (int) ($b->getDivision()?->getId()),
            (string) ($b->getGroup()?->getName()),
            self::roundNumber($b->getRoundLabel()),
            (int) $b->getId(),
        ]);

        return $matches;
    }

    /**
     * Partidos de eliminatoria ordenados por división y ronda del cuadro.
     *
     * @return TennisMatch[]
     */
    public function findKnockoutOrdered(?Tournament $tournament = null): array
    {
        $builder = $this->createQueryBuilder('m')
            ->addSelect('m1', 'm2', 'd')
            ->leftJoin('m.player1', 'm1')
            ->leftJoin('m.player2', 'm2')
            ->leftJoin('m.division', 'd')
            ->andWhere('m.phase <> :phase')
            ->setParameter('phase', MatchPhase::GROUP_STAGE)
            ->orderBy('m.id', 'ASC');

        if (null !== $tournament) {
            $builder->andWhere('m.tournament = :tournament')->setParameter('tournament', $tournament);
        }

        $matches = $builder->getQuery()->getResult();

        usort($matches, static fn (TennisMatch $a, TennisMatch $b): int => [
            (int) ($a->getDivision()?->getId()),
            self::phasePosition($a->getPhase()),
            self::roundNumber($a->getRoundLabel()),
            (int) $a->getId(),
        ] <=> [
            (int) ($b->getDivision()?->getId()),
            self::phasePosition($b->getPhase()),
            self::roundNumber($b->getRoundLabel()),
            (int) $b->getId(),
        ]);

        return $matches;
    }

    private static function phasePosition(MatchPhase $phase): int
    {
        $position = array_search($phase, MatchPhase::cases(), true);

        return false === $position ? PHP_INT_MAX : (int) $position;
    }

    private static function roundNumber(?string $roundLabel): int
    {
        if (null !== $roundLabel && 1 === preg_match('/(\d+)/', $roundLabel, $matches)) {
            return (int) $matches[1];
        }

        return 0;
    }
}
