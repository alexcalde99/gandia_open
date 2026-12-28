<?php

declare(strict_types=1);

namespace App\DTO;

/**
 * Contadores del panel de administración.
 */
final readonly class DashboardSummary
{
    public function __construct(
        public int $tournaments,
        public int $players,
        public int $registrations,
        public int $pendingMatches,
        public int $incomeCents,
    ) {
    }

    public function getIncomeEuros(): float
    {
        return $this->incomeCents / 100;
    }
}
