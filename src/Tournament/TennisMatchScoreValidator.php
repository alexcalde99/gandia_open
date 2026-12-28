<?php

declare(strict_types=1);

namespace App\Tournament;

use App\Entity\MatchSet;
use App\Entity\TennisMatch;
use App\Enum\MatchStatus;

/**
 * Valida el marcador de un partido contra el formato oficial:
 * 2 sets normales y, solo si hay empate a 1, un súper tie-break a 10 puntos con 2 de diferencia.
 */
final class TennisMatchScoreValidator
{
    private const REGULAR_SETS = 2;
    private const SUPER_TIE_BREAK_POINTS = 10;
    private const SUPER_TIE_BREAK_MIN_DIFFERENCE = 2;

    /**
     * @throws \DomainException si el marcador incumple el formato oficial
     */
    public function validate(TennisMatch $match): void
    {
        if (!$match->isCompleted()) {
            throw new \DomainException('Un partido pendiente no tiene marcador que validar.');
        }

        $winner = $match->getWinner();

        if (null === $winner) {
            throw new \DomainException('El partido está finalizado pero no tiene ganador.');
        }

        if ($winner !== $match->getPlayer1() && $winner !== $match->getPlayer2()) {
            throw new \DomainException('El ganador del partido no es ninguno de los dos jugadores.');
        }

        if (MatchStatus::PLAYED !== $match->getStatus()) {
            // Incomparecencias y retiradas no exigen el marcador completo.
            return;
        }

        $set1 = $match->getRegularSet(1);
        $set2 = $match->getRegularSet(2);

        if (null === $set1 || null === $set2 || self::REGULAR_SETS !== $this->countRegularSets($match)) {
            throw new \DomainException('Un partido jugado debe tener exactamente los sets 1 y 2.');
        }

        $superTieBreaks = $this->superTieBreaks($match);
        $setsWonByPlayer1 = $this->countSetsWonBy($match, 1);
        $setsWonByPlayer2 = $this->countSetsWonBy($match, 2);

        if (0 === $setsWonByPlayer1 + $setsWonByPlayer2) {
            throw new \DomainException('Los sets no pueden terminar en empate.');
        }

        if ($setsWonByPlayer1 === $setsWonByPlayer2) {
            if (1 !== count($superTieBreaks)) {
                throw new \DomainException('Un partido con empate a 1 set debe tener exactamente un súper tie-break.');
            }

            $this->assertSuperTieBreakScore($superTieBreaks[0]);
            $decidedBySuperTieBreak = true;
            $expectedWinnerSide = $superTieBreaks[0]->getWinnerSide();
        } else {
            if ([] !== $superTieBreaks) {
                throw new \DomainException('Un partido resuelto en 2 sets no puede tener súper tie-break.');
            }

            $decidedBySuperTieBreak = false;
            $expectedWinnerSide = $setsWonByPlayer1 > $setsWonByPlayer2 ? 1 : 2;
        }

        if ($match->isDecidedBySuperTieBreak() !== $decidedBySuperTieBreak) {
            throw new \DomainException('El indicador de súper tie-break no coincide con el marcador.');
        }

        $expectedWinner = 1 === $expectedWinnerSide ? $match->getPlayer1() : $match->getPlayer2();

        if ($winner !== $expectedWinner) {
            throw new \DomainException('El ganador del partido no coincide con el marcador de los sets.');
        }
    }

    private function countRegularSets(TennisMatch $match): int
    {
        $count = 0;

        foreach ($match->getSets() as $set) {
            if (!$set->isSuperTieBreak()) {
                ++$count;
            }
        }

        return $count;
    }

    private function countSetsWonBy(TennisMatch $match, int $side): int
    {
        $count = 0;

        foreach ($match->getSets() as $set) {
            if ($set->isSuperTieBreak()) {
                continue;
            }

            if ($side === $set->getWinnerSide()) {
                ++$count;
            }
        }

        return $count;
    }

    /**
     * @return list<MatchSet>
     */
    private function superTieBreaks(TennisMatch $match): array
    {
        $superTieBreaks = [];

        foreach ($match->getSets() as $set) {
            if ($set->isSuperTieBreak()) {
                $superTieBreaks[] = $set;
            }
        }

        return $superTieBreaks;
    }

    private function assertSuperTieBreakScore(MatchSet $set): void
    {
        $player1Games = $set->getPlayer1Games();
        $player2Games = $set->getPlayer2Games();
        $highest = max($player1Games, $player2Games);

        if ($highest < self::SUPER_TIE_BREAK_POINTS) {
            throw new \DomainException(sprintf(
                'El súper tie-break se juega a %d puntos (marcador: %d-%d).',
                self::SUPER_TIE_BREAK_POINTS,
                $player1Games,
                $player2Games,
            ));
        }

        if (abs($player1Games - $player2Games) < self::SUPER_TIE_BREAK_MIN_DIFFERENCE) {
            throw new \DomainException(sprintf(
                'El súper tie-break exige %d puntos de diferencia (marcador: %d-%d).',
                self::SUPER_TIE_BREAK_MIN_DIFFERENCE,
                $player1Games,
                $player2Games,
            ));
        }
    }
}
