<?php

declare(strict_types=1);

namespace App\Tournament;

use App\Entity\Division;
use App\Entity\Player;
use App\Entity\Registration;
use App\Entity\TennisMatch;
use App\Entity\Tournament;
use App\Entity\TournamentGroup;
use App\Enum\MatchPhase;
use App\Enum\MatchStatus;

/**
 * Genera el calendario de liguilla (todos contra todos) de un grupo.
 *
 * Método del círculo: determinista, sin aleatoriedad, con el orden de los inscritos
 * del grupo como entrada. Con n jugadores par salen n-1 jornadas de n/2 partidos;
 * con n impar, n jornadas con un descanso (bye) por jornada.
 */
final class GroupStageRoundRobinGenerator
{
    private const MIN_PLAYERS = 2;

    /**
     * @return list<TennisMatch>
     */
    public function generateForDivision(Division $division): array
    {
        $matches = [];

        foreach ($division->getGroups() as $group) {
            if (count($this->collectPlayers($group)) < self::MIN_PLAYERS) {
                continue;
            }

            foreach ($this->generateForGroup($group) as $match) {
                $matches[] = $match;
            }
        }

        return $matches;
    }

    /**
     * @return list<TennisMatch>
     */
    public function generateForGroup(TournamentGroup $group): array
    {
        $division = $group->getDivision();

        if (null === $division) {
            throw new \DomainException(sprintf('El grupo «%s» no pertenece a ninguna división.', $group->getCode()));
        }

        $tournament = $division->getTournament();

        if (null === $tournament) {
            throw new \DomainException(sprintf('La división «%s» no pertenece a ningún torneo.', $division->getName()));
        }

        $players = $this->collectPlayers($group);

        if (count($players) < self::MIN_PLAYERS) {
            throw new \DomainException(sprintf('El grupo «%s» necesita al menos %d inscritos válidos para generar la liguilla (hay %d).', $group->getCode(), self::MIN_PLAYERS, count($players)));
        }

        $matches = [];

        foreach ($this->buildSchedule($players) as $roundIndex => $pairs) {
            $roundLabel = sprintf('Jornada %d', $roundIndex + 1);

            foreach ($pairs as [$player1, $player2]) {
                $matches[] = $this->createMatch($group, $division, $tournament, $roundLabel, $player1, $player2);
            }
        }

        return $matches;
    }

    /**
     * Inscritos jugables del grupo (sin descalificados y con jugador asignado).
     *
     * @return list<Player>
     */
    private function collectPlayers(TournamentGroup $group): array
    {
        $players = [];
        $seen = [];

        /** @var Registration $registration */
        foreach ($group->getRegistrations() as $registration) {
            if ($registration->isDisqualified()) {
                continue;
            }

            $player = $registration->getPlayer();

            if (null === $player) {
                continue;
            }

            $key = spl_object_id($player);

            if (isset($seen[$key])) {
                throw new \DomainException(sprintf('El jugador «%s» está inscrito dos veces en el grupo «%s».', $player->getName(), $group->getCode()));
            }

            $seen[$key] = true;
            $players[] = $player;
        }

        return $players;
    }

    /**
     * Calendario round-robin: lista de jornadas, cada una con sus parejas de jugadores.
     *
     * @param list<Player> $players
     *
     * @return list<list<array{Player, Player}>>
     */
    private function buildSchedule(array $players): array
    {
        $slots = $players;

        if (1 === count($slots) % 2) {
            $slots[] = null;
        }

        $slotCount = count($slots);
        $half = intdiv($slotCount, 2);
        $rotation = $slots;
        $schedule = [];

        for ($round = 0; $round < $slotCount - 1; $round++) {
            $pairs = [];

            for ($index = 0; $index < $half; $index++) {
                $player1 = $rotation[$index];
                $player2 = $rotation[$slotCount - 1 - $index];

                if (null === $player1 || null === $player2) {
                    continue;
                }

                if (1 === $round % 2) {
                    [$player1, $player2] = [$player2, $player1];
                }

                $pairs[] = [$player1, $player2];
            }

            $schedule[] = $pairs;
            $rotation = $this->rotate($rotation);
        }

        return $schedule;
    }

    /**
     * Rota todos los slots menos el primero (que queda fijo).
     *
     * @param list<Player|null> $rotation
     *
     * @return list<Player|null>
     */
    private function rotate(array $rotation): array
    {
        $first = array_shift($rotation);
        $last = array_pop($rotation);
        array_unshift($rotation, $last);

        return [$first, ...$rotation];
    }

    private function createMatch(TournamentGroup $group, Division $division, Tournament $tournament, string $roundLabel, Player $player1, Player $player2): TennisMatch
    {
        $match = new TennisMatch();
        $match->setPhase(MatchPhase::GROUP_STAGE);
        $match->setRoundLabel($roundLabel);
        $match->setStatus(MatchStatus::PENDING);
        $match->setPlayer1($player1);
        $match->setPlayer2($player2);

        $tournament->addMatch($match);
        $division->addMatch($match);
        $group->addMatch($match);

        return $match;
    }
}
