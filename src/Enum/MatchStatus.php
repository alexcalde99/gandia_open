<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Estado de un partido.
 */
enum MatchStatus: string
{
    case PENDING = 'pending';
    case PLAYED = 'played';
    case RETIRED = 'retired';
    case WALKOVER = 'walkover';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pendiente',
            self::PLAYED => 'Jugado',
            self::RETIRED => 'Retirada',
            self::WALKOVER => 'Incomparecencia',
        };
    }

    public function isCompleted(): bool
    {
        return self::PENDING !== $this;
    }
}
