<?php

declare(strict_types=1);

namespace App\Tournament;

use App\Entity\Player;

/**
 * Fila de la clasificación de un grupo de liguilla.
 */
final readonly class StandingRow
{
    public function __construct(
        public Player $player,
        public int $position,
        public int $played,
        public int $wins,
        public int $losses,
        public int $points,
        public int $setsWon,
        public int $setsLost,
        public int $gamesWon,
        public int $gamesLost,
        public bool $qualified = false,
    ) {
    }

    public function getSetsDifference(): int
    {
        return $this->setsWon - $this->setsLost;
    }

    public function getGamesDifference(): int
    {
        return $this->gamesWon - $this->gamesLost;
    }

    /**
     * @return array{position: int, player: string, played: int, wins: int, losses: int, points: int, setsWon: int, setsLost: int, gamesWon: int, gamesLost: int, qualified: bool}
     */
    public function toArray(): array
    {
        return [
            'position' => $this->position,
            'player' => $this->player->getName(),
            'played' => $this->played,
            'wins' => $this->wins,
            'losses' => $this->losses,
            'points' => $this->points,
            'setsWon' => $this->setsWon,
            'setsLost' => $this->setsLost,
            'gamesWon' => $this->gamesWon,
            'gamesLost' => $this->gamesLost,
            'qualified' => $this->qualified,
        ];
    }
}
