<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\DashboardSummary;
use App\Enum\MatchStatus;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Datos agregados para el panel de administración.
 */
final readonly class DashboardService
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function summary(): DashboardSummary
    {
        return new DashboardSummary(
            tournaments: $this->count('SELECT COUNT(t.id) FROM App\Entity\Tournament t'),
            players: $this->count('SELECT COUNT(p.id) FROM App\Entity\Player p'),
            registrations: $this->count('SELECT COUNT(r.id) FROM App\Entity\Registration r'),
            pendingMatches: $this->count(
                'SELECT COUNT(m.id) FROM App\Entity\TennisMatch m WHERE m.status = :status',
                ['status' => MatchStatus::PENDING],
            ),
            incomeCents: $this->count('SELECT COALESCE(SUM(pay.amount), 0) FROM App\Entity\Payment pay'),
        );
    }

    private function count(string $dql, array $parameters = []): int
    {
        return (int) $this->entityManager->createQuery($dql)
            ->setParameters($parameters)
            ->getSingleScalarResult();
    }
}
