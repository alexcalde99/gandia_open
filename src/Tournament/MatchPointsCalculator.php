<?php

declare(strict_types=1);

namespace App\Tournament;

use App\Entity\TennisMatch;

/**
 * Puntos de liguilla de un partido, según la regla de puntuación vigente.
 */
final class MatchPointsCalculator
{
    /**
     * @return array{player1: int, player2: int}
     */
    public function calculate(TennisMatch $match, ScoringRule $rule): array
    {
        if (!$match->isCompleted()) {
            throw new \DomainException('No se pueden calcular puntos de un partido pendiente.');
        }

        $winner = $match->getWinner();

        if (null === $winner) {
            throw new \DomainException('El partido está finalizado pero no tiene ganador.');
        }

        if ($winner === $match->getPlayer1()) {
            $winnerSide = 1;
        } elseif ($winner === $match->getPlayer2()) {
            $winnerSide = 2;
        } else {
            throw new \DomainException('El ganador del partido no es ninguno de los dos jugadores.');
        }

        $decidedBySuperTieBreak = $match->isDecidedBySuperTieBreak() || null !== $match->getSuperTieBreak();

        $winnerPoints = $decidedBySuperTieBreak ? $rule->superTieBreakWin : $rule->straightSetsWin;
        $loserPoints = $decidedBySuperTieBreak ? $rule->superTieBreakLoss : $rule->straightSetsLoss;

        return 1 === $winnerSide
            ? ['player1' => $winnerPoints, 'player2' => $loserPoints]
            : ['player1' => $loserPoints, 'player2' => $winnerPoints];
    }

    /**
     * Escribe en el propio partido los puntos calculados.
     */
    public function apply(TennisMatch $match, ScoringRule $rule): TennisMatch
    {
        $points = $this->calculate($match, $rule);

        $match->setPlayer1Points($points['player1']);
        $match->setPlayer2Points($points['player2']);

        return $match;
    }
}
