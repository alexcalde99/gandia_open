<?php

declare(strict_types=1);

namespace App\Tournament;

use App\Entity\Division;
use App\Entity\Player;
use App\Entity\TennisMatch;
use App\Entity\Tournament;
use App\Enum\MatchPhase;
use App\Enum\TournamentFormat;

/**
 * Cuadro de 16 con cruces entre los dos grupos (1ºA-8ºB, 4ºB-5ºA...).
 *
 * Se construye de atrás hacia adelante (final -> semifinales -> cuartos -> octavos) para poder
 * enlazar nextMatch/nextMatchSlot y loserNextMatch/loserNextMatchSlot al crear cada partido.
 * Los perdedores de las semifinales van al partido de 3º y 4º puesto.
 */
final class TwoGroupsTop8CrossoverGenerator implements BracketGeneratorInterface
{
    private const GROUP_CODES = ['A', 'B'];
    private const QUALIFIERS_NEEDED = 8;
    private const BRACKET_SIZE = 16;

    /**
     * Octavos del lado izquierdo (camino a la semifinal 1):
     * [etiqueta, código local, posición local, código visitante, posición visitante].
     */
    private const LEFT_ROUND_OF_16 = [
        ['Octavo 1', 'A', 1, 'B', 8],
        ['Octavo 2', 'B', 4, 'A', 5],
        ['Octavo 3', 'A', 3, 'B', 6],
        ['Octavo 4', 'B', 2, 'A', 7],
    ];

    /**
     * Octavos del lado derecho (camino a la semifinal 2).
     */
    private const RIGHT_ROUND_OF_16 = [
        ['Octavo 5', 'B', 1, 'A', 8],
        ['Octavo 6', 'A', 4, 'B', 5],
        ['Octavo 7', 'B', 3, 'A', 6],
        ['Octavo 8', 'A', 2, 'B', 7],
    ];

    public function supports(TournamentFormat $format): bool
    {
        return TournamentFormat::TWO_GROUPS_TOP8_CROSSOVER === $format;
    }

    public function generate(Division $division, array $rankingsByGroupCode): array
    {
        if (!$this->supports($division->getFormat())) {
            throw new \DomainException(sprintf(
                'El generador de cruces cruzados no soporta el formato "%s".',
                $division->getFormat()->value,
            ));
        }

        $tournament = $division->getTournament();

        if (null === $tournament) {
            throw new \DomainException('La división no pertenece a ningún torneo.');
        }

        $this->assertDivisionSupportsBracket($division);
        $this->assertRankings($rankingsByGroupCode);

        $final = $this->createMatch($division, $tournament, MatchPhase::FINAL, 'Final');
        $thirdPlace = $this->createMatch($division, $tournament, MatchPhase::THIRD_PLACE, '3º y 4º puesto');

        $semiFinals = [];

        foreach ([1, 2] as $slot) {
            $semiFinal = $this->createMatch($division, $tournament, MatchPhase::SEMI_FINAL, sprintf('Semifinal %d', $slot));
            $this->linkToNextMatch($semiFinal, $final, $slot);
            $this->linkToLoserNextMatch($semiFinal, $thirdPlace, $slot);
            $semiFinals[] = $semiFinal;
        }

        $quarterFinals = [];
        $quarterTargets = [
            [$semiFinals[0], 1],
            [$semiFinals[0], 2],
            [$semiFinals[1], 1],
            [$semiFinals[1], 2],
        ];

        foreach ($quarterTargets as $index => [$target, $slot]) {
            $quarterFinal = $this->createMatch($division, $tournament, MatchPhase::QUARTER_FINAL, sprintf('Cuarto %d', $index + 1));
            $this->linkToNextMatch($quarterFinal, $target, $slot);
            $quarterFinals[] = $quarterFinal;
        }

        $roundOf16 = [];
        $pairings = [...self::LEFT_ROUND_OF_16, ...self::RIGHT_ROUND_OF_16];

        foreach ($pairings as $index => [$label, $homeCode, $homePosition, $awayCode, $awayPosition]) {
            $match = $this->createMatch($division, $tournament, MatchPhase::ROUND_OF_16, $label);
            $match->setPlayer1($rankingsByGroupCode[$homeCode][$homePosition - 1]);
            $match->setPlayer2($rankingsByGroupCode[$awayCode][$awayPosition - 1]);

            $this->linkToNextMatch($match, $quarterFinals[intdiv($index, 2)], 0 === $index % 2 ? 1 : 2);
            $roundOf16[] = $match;
        }

        return [...$roundOf16, ...$quarterFinals, ...$semiFinals, $thirdPlace, $final];
    }

    private function assertDivisionSupportsBracket(Division $division): void
    {
        if (self::BRACKET_SIZE !== $division->getBracketSize()) {
            throw new \DomainException(sprintf(
                'El cuadro de cruces cruzados exige un cuadro de %d jugadores (configurado: %d).',
                self::BRACKET_SIZE,
                $division->getBracketSize(),
            ));
        }

        if ($division->getQualifiersPerGroup() < self::QUALIFIERS_NEEDED) {
            throw new \DomainException(sprintf(
                'Cada grupo debe clasificar al menos %d jugadores (configurado: %d).',
                self::QUALIFIERS_NEEDED,
                $division->getQualifiersPerGroup(),
            ));
        }
    }

    /**
     * @param array<string, list<Player>> $rankingsByGroupCode
     */
    private function assertRankings(array $rankingsByGroupCode): void
    {
        $seen = [];

        foreach (self::GROUP_CODES as $code) {
            $players = $rankingsByGroupCode[$code] ?? null;

            if (!is_array($players)) {
                throw new \DomainException(sprintf('Falta la clasificación del grupo "%s".', $code));
            }

            if (count($players) < self::QUALIFIERS_NEEDED) {
                throw new \DomainException(sprintf(
                    'El grupo "%s" debe aportar %d clasificados al cuadro (recibidos: %d).',
                    $code,
                    self::QUALIFIERS_NEEDED,
                    count($players),
                ));
            }

            foreach (array_slice($players, 0, self::QUALIFIERS_NEEDED) as $position => $player) {
                if (!$player instanceof Player) {
                    throw new \DomainException(sprintf(
                        'La posición %d del grupo "%s" no es un jugador válido.',
                        $position + 1,
                        $code,
                    ));
                }

                $key = spl_object_id($player);

                if (isset($seen[$key])) {
                    throw new \DomainException(sprintf(
                        'El jugador "%s" aparece duplicado en la clasificación.',
                        $player->getName(),
                    ));
                }

                $seen[$key] = true;
            }
        }
    }

    private function createMatch(Division $division, Tournament $tournament, MatchPhase $phase, string $roundLabel): TennisMatch
    {
        $match = new TennisMatch();
        $match->setPhase($phase);
        $match->setRoundLabel($roundLabel);
        $match->setTournament($tournament);

        $division->addMatch($match);
        $tournament->addMatch($match);

        return $match;
    }

    private function linkToNextMatch(TennisMatch $match, TennisMatch $nextMatch, int $slot): void
    {
        $match->setNextMatch($nextMatch);
        $match->setNextMatchSlot($slot);
    }

    private function linkToLoserNextMatch(TennisMatch $match, TennisMatch $loserNextMatch, int $slot): void
    {
        $match->setLoserNextMatch($loserNextMatch);
        $match->setLoserNextMatchSlot($slot);
    }
}
