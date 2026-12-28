<?php

declare(strict_types=1);

namespace App\Tests\Unit\Tournament;

use App\Entity\Division;
use App\Entity\Player;
use App\Entity\TennisMatch;
use App\Entity\Tournament;
use App\Enum\MatchPhase;
use App\Enum\TournamentFormat;
use App\Tournament\TwoGroupsTop8CrossoverGenerator;
use PHPUnit\Framework\TestCase;

final class TwoGroupsTop8CrossoverGeneratorTest extends TestCase
{
    private TwoGroupsTop8CrossoverGenerator $generator;

    protected function setUp(): void
    {
        $this->generator = new TwoGroupsTop8CrossoverGenerator();
    }

    public function testSupports_withCrossoverFormat_returnsTrue(): void
    {
        self::assertTrue($this->generator->supports(TournamentFormat::TWO_GROUPS_TOP8_CROSSOVER));
    }

    public function testGenerate_withValidRankings_createsSixteenLinkedMatches(): void
    {
        $division = $this->createDivision();

        $matches = $this->generator->generate($division, $this->createRankings());

        self::assertCount(16, $matches);
        self::assertCount(16, $division->getMatches());
        self::assertCount(16, $division->getTournament()->getMatches());

        foreach ($matches as $match) {
            self::assertSame($division, $match->getDivision());
            self::assertSame($division->getTournament(), $match->getTournament());
        }

        $roundOf16 = array_slice($matches, 0, 8);
        $quarterFinals = array_slice($matches, 8, 4);
        $semiFinals = array_slice($matches, 12, 2);
        $thirdPlace = $matches[14];
        $final = $matches[15];

        self::assertCount(8, $this->byPhase($roundOf16, MatchPhase::ROUND_OF_16));
        self::assertCount(4, $this->byPhase($quarterFinals, MatchPhase::QUARTER_FINAL));
        self::assertCount(2, $this->byPhase($semiFinals, MatchPhase::SEMI_FINAL));
        self::assertSame(MatchPhase::THIRD_PLACE, $thirdPlace->getPhase());
        self::assertSame(MatchPhase::FINAL, $final->getPhase());

        $this->assertRoundOf16Pairings($roundOf16);
        $this->assertRoundOf16Links($roundOf16, $quarterFinals);
        $this->assertKnockoutLinks($quarterFinals, $semiFinals, $thirdPlace, $final);
    }

    public function testGenerate_withoutTournament_throwsDomainException(): void
    {
        $division = $this->createDivision()->setTournament(null);

        $this->expectException(\DomainException::class);

        $this->generator->generate($division, $this->createRankings());
    }

    public function testGenerate_withWrongBracketSize_throwsDomainException(): void
    {
        $division = $this->createDivision(bracketSize: 8);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('exige un cuadro de 16 jugadores');

        $this->generator->generate($division, $this->createRankings());
    }

    public function testGenerate_withTooFewQualifiersPerGroup_throwsDomainException(): void
    {
        $division = $this->createDivision(qualifiersPerGroup: 4);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('al menos 8 jugadores');

        $this->generator->generate($division, $this->createRankings());
    }

    public function testGenerate_withMissingGroupRanking_throwsDomainException(): void
    {
        $division = $this->createDivision();
        $rankings = $this->createRankings();
        unset($rankings['B']);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('grupo "B"');

        $this->generator->generate($division, $rankings);
    }

    public function testGenerate_withIncompleteGroupRanking_throwsDomainException(): void
    {
        $division = $this->createDivision();
        $rankings = $this->createRankings();
        $rankings['A'] = array_slice($rankings['A'], 0, 7);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('debe aportar 8 clasificados');

        $this->generator->generate($division, $rankings);
    }

    public function testGenerate_withPlayerRepeatedInBothGroups_throwsDomainException(): void
    {
        $division = $this->createDivision();
        $rankings = $this->createRankings();
        $rankings['B'][0] = $rankings['A'][0];

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('duplicado');

        $this->generator->generate($division, $rankings);
    }

    private function createDivision(int $bracketSize = 16, int $qualifiersPerGroup = 8): Division
    {
        return (new Division())
            ->setName('Individual masculino')
            ->setTournament(new Tournament())
            ->setBracketSize($bracketSize)
            ->setQualifiersPerGroup($qualifiersPerGroup);
    }

    /**
     * @return array<string, list<Player>>
     */
    private function createRankings(): array
    {
        return [
            'A' => $this->createPlayers('A', 8),
            'B' => $this->createPlayers('B', 8),
        ];
    }

    /**
     * @return list<Player>
     */
    private function createPlayers(string $groupCode, int $count): array
    {
        $players = [];

        for ($position = 1; $position <= $count; ++$position) {
            $players[] = (new Player())->setName($groupCode.$position);
        }

        return $players;
    }

    /**
     * @param list<TennisMatch> $matches
     *
     * @return list<TennisMatch>
     */
    private function byPhase(array $matches, MatchPhase $phase): array
    {
        return array_values(array_filter(
            $matches,
            static fn (TennisMatch $match): bool => $phase === $match->getPhase(),
        ));
    }

    /**
     * @param list<TennisMatch> $roundOf16
     */
    private function assertRoundOf16Pairings(array $roundOf16): void
    {
        $expected = [
            ['A1', 'B8'],
            ['B4', 'A5'],
            ['A3', 'B6'],
            ['B2', 'A7'],
            ['B1', 'A8'],
            ['A4', 'B5'],
            ['B3', 'A6'],
            ['A2', 'B7'],
        ];

        self::assertCount(count($expected), $roundOf16);

        foreach ($expected as $index => [$player1, $player2]) {
            $match = $roundOf16[$index];

            self::assertSame($player1, $match->getPlayer1()?->getName());
            self::assertSame($player2, $match->getPlayer2()?->getName());
            self::assertSame(sprintf('Octavo %d', $index + 1), $match->getRoundLabel());
        }
    }

    /**
     * @param list<TennisMatch> $roundOf16
     * @param list<TennisMatch> $quarterFinals
     */
    private function assertRoundOf16Links(array $roundOf16, array $quarterFinals): void
    {
        foreach ($roundOf16 as $index => $match) {
            self::assertSame($quarterFinals[intdiv($index, 2)], $match->getNextMatch());
            self::assertSame(0 === $index % 2 ? 1 : 2, $match->getNextMatchSlot());
            self::assertNull($match->getLoserNextMatch());
            self::assertNull($match->getLoserNextMatchSlot());
        }
    }

    /**
     * @param list<TennisMatch> $quarterFinals
     * @param list<TennisMatch> $semiFinals
     */
    private function assertKnockoutLinks(
        array $quarterFinals,
        array $semiFinals,
        TennisMatch $thirdPlace,
        TennisMatch $final,
    ): void {
        $quarterTargets = [[0, 1], [0, 2], [1, 1], [1, 2]];

        foreach ($quarterTargets as $index => [$semiFinalIndex, $slot]) {
            $quarterFinal = $quarterFinals[$index];

            self::assertSame($semiFinals[$semiFinalIndex], $quarterFinal->getNextMatch());
            self::assertSame($slot, $quarterFinal->getNextMatchSlot());
            self::assertSame(sprintf('Cuarto %d', $index + 1), $quarterFinal->getRoundLabel());
        }

        foreach ($semiFinals as $index => $semiFinal) {
            self::assertSame($final, $semiFinal->getNextMatch());
            self::assertSame($index + 1, $semiFinal->getNextMatchSlot());
            self::assertSame($thirdPlace, $semiFinal->getLoserNextMatch());
            self::assertSame($index + 1, $semiFinal->getLoserNextMatchSlot());
            self::assertSame(sprintf('Semifinal %d', $index + 1), $semiFinal->getRoundLabel());
        }

        self::assertNull($final->getNextMatch());
        self::assertNull($final->getLoserNextMatch());
        self::assertSame('Final', $final->getRoundLabel());
        self::assertSame('3º y 4º puesto', $thirdPlace->getRoundLabel());
    }
}
