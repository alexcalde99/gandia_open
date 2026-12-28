<?php

declare(strict_types=1);

namespace App\Tournament;

use App\Entity\Player;
use App\Entity\TennisMatch;
use App\Entity\TournamentGroup;
use App\Enum\MatchPhase;

/**
 * Clasificación de un grupo de liguilla con los criterios de desempate oficiales:
 * puntos > victorias > diferencia de sets > diferencia de games > games ganados > sets ganados.
 *
 * El nombre del jugador solo actúa como último desempate determinista, no oficial.
 */
final class StandingsCalculator
{
    public function __construct(
        private readonly MatchPointsCalculator $pointsCalculator = new MatchPointsCalculator(),
    ) {
    }

    /**
     * @return list<StandingRow>
     */
    public function calculate(TournamentGroup $group, ?ScoringRule $rule = null): array
    {
        $rule ??= $this->resolveRule($group);
        $stats = [];

        foreach ($group->getRegistrations() as $registration) {
            $player = $registration->getPlayer();

            if (null === $player || $registration->isDisqualified()) {
                continue;
            }

            $stats[spl_object_id($player)] = $this->emptyStats($player);
        }

        foreach ($group->getMatches() as $match) {
            if (MatchPhase::GROUP_STAGE !== $match->getPhase() || !$match->isCompleted()) {
                continue;
            }

            $this->accumulate($stats, $match, $rule);
        }

        $rows = array_values($stats);
        usort($rows, $this->compare(...));

        $qualifiersCount = $group->getQualifiersCount();

        $standings = [];

        foreach ($rows as $index => $row) {
            $standings[] = $this->toStandingRow($row, $index + 1, $index < $qualifiersCount);
        }

        return $standings;
    }

    private function resolveRule(TournamentGroup $group): ScoringRule
    {
        $tournament = $group->getDivision()?->getTournament();

        return null === $tournament ? ScoringRule::standard() : ScoringRule::forMatch($tournament);
    }

    /**
     * @return array{player: Player, played: int, wins: int, losses: int, points: int, setsWon: int, setsLost: int, gamesWon: int, gamesLost: int}
     */
    private function emptyStats(Player $player): array
    {
        return [
            'player' => $player,
            'played' => 0,
            'wins' => 0,
            'losses' => 0,
            'points' => 0,
            'setsWon' => 0,
            'setsLost' => 0,
            'gamesWon' => 0,
            'gamesLost' => 0,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $stats
     */
    private function accumulate(array &$stats, TennisMatch $match, ScoringRule $rule): void
    {
        $player1 = $match->getPlayer1();
        $player2 = $match->getPlayer2();

        if (null === $player1 || null === $player2) {
            return;
        }

        $key1 = spl_object_id($player1);
        $key2 = spl_object_id($player2);

        if (!isset($stats[$key1], $stats[$key2])) {
            return;
        }

        $points = $this->pointsCalculator->calculate($match, $rule);

        $stats[$key1]['played']++;
        $stats[$key2]['played']++;
        $stats[$key1]['points'] += $points['player1'];
        $stats[$key2]['points'] += $points['player2'];

        $winner = $match->getWinner();

        if ($winner === $player1) {
            $stats[$key1]['wins']++;
            $stats[$key2]['losses']++;
        } elseif ($winner === $player2) {
            $stats[$key2]['wins']++;
            $stats[$key1]['losses']++;
        }

        foreach ($match->getSets() as $set) {
            $side = $set->getWinnerSide();

            if (0 === $side) {
                continue;
            }

            $winnerKey = 1 === $side ? $key1 : $key2;
            $loserKey = 1 === $side ? $key2 : $key1;

            $stats[$winnerKey]['setsWon']++;
            $stats[$loserKey]['setsLost']++;

            if ($set->isSuperTieBreak()) {
                // El súper tie-break cuenta como set, pero sus puntos no son games.
                continue;
            }

            $stats[$key1]['gamesWon'] += $set->getPlayer1Games();
            $stats[$key1]['gamesLost'] += $set->getPlayer2Games();
            $stats[$key2]['gamesWon'] += $set->getPlayer2Games();
            $stats[$key2]['gamesLost'] += $set->getPlayer1Games();
        }
    }

    /**
     * @param array<string, mixed> $first
     * @param array<string, mixed> $second
     */
    private function compare(array $first, array $second): int
    {
        return $second['points'] <=> $first['points']
            ?: $second['wins'] <=> $first['wins']
            ?: ($second['setsWon'] - $second['setsLost']) <=> ($first['setsWon'] - $first['setsLost'])
            ?: ($second['gamesWon'] - $second['gamesLost']) <=> ($first['gamesWon'] - $first['gamesLost'])
            ?: $second['gamesWon'] <=> $first['gamesWon']
            ?: $second['setsWon'] <=> $first['setsWon']
            ?: strcmp($first['player']->getName(), $second['player']->getName());
    }

    /**
     * @param array<string, mixed> $row
     */
    private function toStandingRow(array $row, int $position, bool $qualified): StandingRow
    {
        return new StandingRow(
            player: $row['player'],
            position: $position,
            played: $row['played'],
            wins: $row['wins'],
            losses: $row['losses'],
            points: $row['points'],
            setsWon: $row['setsWon'],
            setsLost: $row['setsLost'],
            gamesWon: $row['gamesWon'],
            gamesLost: $row['gamesLost'],
            qualified: $qualified,
        );
    }
}
