<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Payment;
use App\Entity\Registration;
use App\Entity\Tournament;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Payment>
 */
class PaymentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Payment::class);
    }

    /**
     * @return Payment[]
     */
    public function findByRegistrationOrdered(Registration $registration): array
    {
        return $this->findBy(['registration' => $registration], ['paidAt' => 'ASC']);
    }

    /**
     * Suma de los pagos de una inscripción, en céntimos.
     */
    public function sumAmountByRegistration(Registration $registration): int
    {
        $total = $this->createQueryBuilder('p')
            ->select('COALESCE(SUM(p.amount), 0)')
            ->andWhere('p.registration = :registration')
            ->setParameter('registration', $registration)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $total;
    }

    /**
     * @return Payment[]
     */
    public function findByTournament(Tournament $tournament): array
    {
        return $this->createQueryBuilder('p')
            ->addSelect('r')
            ->innerJoin('p.registration', 'r')
            ->andWhere('r.tournament = :tournament')
            ->setParameter('tournament', $tournament)
            ->orderBy('p.paidAt', 'ASC')
            ->addOrderBy('p.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Suma de los pagos de un torneo, en céntimos.
     */
    public function sumAmountByTournament(Tournament $tournament): int
    {
        $total = $this->createQueryBuilder('p')
            ->select('COALESCE(SUM(p.amount), 0)')
            ->innerJoin('p.registration', 'r')
            ->andWhere('r.tournament = :tournament')
            ->setParameter('tournament', $tournament)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $total;
    }
}
