<?php

declare(strict_types=1);

namespace App\Enum;

/**
 * Fase del torneo en la que se disputa un partido.
 */
enum MatchPhase: string
{
    case GROUP_STAGE = 'group_stage';
    case ROUND_OF_16 = 'round_of_16';
    case QUARTER_FINAL = 'quarter_final';
    case SEMI_FINAL = 'semi_final';
    case THIRD_PLACE = 'third_place';
    case FINAL = 'final';

    public function label(): string
    {
        return match ($this) {
            self::GROUP_STAGE => 'Liguilla',
            self::ROUND_OF_16 => 'Octavos de final',
            self::QUARTER_FINAL => 'Cuartos de final',
            self::SEMI_FINAL => 'Semifinales',
            self::THIRD_PLACE => 'Tercer y cuarto puesto',
            self::FINAL => 'Final',
        };
    }

    /**
     * true para cualquier eliminatoria directa (todo lo que no es liguilla).
     */
    public function isKnockout(): bool
    {
        return self::GROUP_STAGE !== $this;
    }
}
