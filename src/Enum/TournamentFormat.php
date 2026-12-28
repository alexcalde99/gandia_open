<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Formato deportivo de una división.
 */
enum TournamentFormat: string
{
    case TWO_GROUPS_TOP8_CROSSOVER = 'two_groups_top8_crossover';

    public function label(): string
    {
        return match ($this) {
            self::TWO_GROUPS_TOP8_CROSSOVER => 'Dos grupos, top 8 y cruces cruzados',
        };
    }
}
