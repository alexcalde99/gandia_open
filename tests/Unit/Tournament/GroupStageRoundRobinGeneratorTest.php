<?php

declare(strict_types=1);

namespace App\Tests\Unit\Tournament;

use App\Entity\Division;
use App\Entity\Player;
use App\Entity\Registration;
use App\Entity\TennisMatch;
use App\Entity\Tournament;
use App\Entity\TournamentGroup;
use App\Enum\MatchPhase;
use App\Enum\MatchStatus;
use App\Tournament\GroupStageRoundRobinGenerator;
use PHPUnit\Framework\TestCase;

final class GroupStageRoundRobinGeneratorTest extends TestCase
{
    private GroupStageRoundRobinGenerator $generator;

    protected function setUp(): void
    {
        $this->generator = new GroupStageRoundRobinGenerator();
    }

    public function testGenerateForGroup_withFourPlayers_createsEveryPairOnceAcrossThreeRounds(): void
    {
        // Arrange
        $group = $this->createGroup(4);

        // Act
        $matches = $this->generator->generateForGroup($group);

        // Assert
        self::assertCount(6, $matches);
        self::assertCount(6, $group->getMatches());
        self::assertSame(
            ['Jornada 1', 'Jornada 2', 'Jornada 3'],
            $this->roundLabels($matches),
        );
        self::assertSame(
            ['A1-A2', 'A1-A3', 'A1-A4', 'A2-A3', 'A2-A4', 'A3-A4'],
            $this->pairKeys($matches),
        );
    }

    public function testGenerateForGroup_withFivePlayers_createsOneByePerRound(): void
    {
        // Arrange
        $group = $this->createGroup(5);

        // Act
        $matches = $this->generator->generateForGroup($group);

        // Assert
        self::assertCount(10, $matches);
        self::assertSame(
            ['Jornada 1', 'Jornada 2', 'Jornada 3', 'Jornada 4', 'Jornada 5'],
            $this->roundLabels($matches),
        );
        self::assertCount(10, array_unique($this->pairKeys($matches)));

        foreach ([1, 2, 3, 4, 5] as $round) {
            self::assertCount(2, $this->byRound($matches, $round));
        }
    }

    public function testGenerateForGroup_withTwelvePlayers_createsSixtySixMatchesAcrossElevenRounds(): void
    {
        // Arrange
        $group = $this->createGroup(12);

        // Act
        $matches = $this->generator->generateForGroup($group);

        // Assert
        self::assertCount(66, $matches);
        self::assertCount(66, array_unique($this->pairKeys($matches)));
        self::assertCount(11, $this->roundLabels($matches));
    }

    public function testGenerateForGroup_linksEveryMatchToGroupDivisionAndTournament(): void
    {
        // Arrange
        $group = $this->createGroup(4);
        $division = $group->getDivision();
        $tournament = $division?->getTournament();

        // Act
        $matches = $this->generator->generateForGroup($group);

        // Assert
        self::assertCount(6, $division?->getMatches() ?? []);
        self::assertCount(6, $tournament?->getMatches() ?? []);

        foreach ($matches as $match) {
            self::assertSame(MatchPhase::GROUP_STAGE, $match->getPhase());
            self::assertSame(MatchStatus::PENDING, $match->getStatus());
            self::assertSame($group, $match->getGroup());
            self::assertSame($division, $match->getDivision());
            self::assertSame($tournament, $match->getTournament());
            self::assertNull($match->getNextMatch());
            self::assertNull($match->getLoserNextMatch());
            self::assertNull($match->getPlayedAt());
            self::assertNotNull($match->getPlayer1());
            self::assertNotNull($match->getPlayer2());
            self::assertNotSame($match->getPlayer1(), $match->getPlayer2());
        }
    }

    public function testGenerateForGroup_withDisqualifiedPlayer_excludesThemFromTheSchedule(): void
    {
        // Arrange
        $group = $this->createGroup(4);
        $registrations = $group->getRegistrations()->toArray();
        $registrations[1]->setIsDisqualified(true);

        // Act
        $matches = $this->generator->generateForGroup($group);

        // Assert
        self::assertCount(3, $matches);
        self::assertSame(['A1-A3', 'A1-A4', 'A3-A4'], $this->pairKeys($matches));
    }

    public function testGenerateForGroup_withRegistrationWithoutPlayer_ignoresIt(): void
    {
        // Arrange
        $group = $this->createGroup(3);
        $group->addRegistration(new Registration());

        // Act
        $matches = $this->generator->generateForGroup($group);

        // Assert
        self::assertCount(3, $matches);
        self::assertSame(['A1-A2', 'A1-A3', 'A2-A3'], $this->pairKeys($matches));
    }

    public function testGenerateForGroup_withLessThanTwoPlayers_throwsDomainException(): void
    {
        // Arrange
        $group = $this->createGroup(1);
        $this->expectException(\DomainException::class);

        // Act & Assert
        $this->generator->generateForGroup($group);
    }

    public function testGenerateForGroup_withDuplicatePlayer_throwsDomainException(): void
    {
        // Arrange
        $group = $this->createGroup(2);
        $group->addRegistration(
            (new Registration())->setPlayer($group->getRegistrations()->first()->getPlayer()),
        );
        $this->expectException(\DomainException::class);

        // Act & Assert
        $this->generator->generateForGroup($group);
    }

    public function testGenerateForGroup_withoutDivision_throwsDomainException(): void
    {
        // Arrange
        $group = (new TournamentGroup())->setName('Grupo X')->setCode('X');
        $this->expectException(\DomainException::class);

        // Act & Assert
        $this->generator->generateForGroup($group);
    }

    public function testGenerateForDivision_skipsGroupsWithLessThanTwoPlayers(): void
    {
        // Arrange
        $division = (new Division())
            ->setName('Individual masculino')
            ->setTournament(new Tournament());

        $groupA = (new TournamentGroup())->setName('Grupo A')->setCode('A');
        $groupB = (new TournamentGroup())->setName('Grupo B')->setCode('B');
        $division->addGroup($groupA);
        $division->addGroup($groupB);

        foreach (['A1', 'A2', 'A3', 'A4', 'A5'] as $name) {
            $groupA->addRegistration(
                (new Registration())->setPlayer((new Player())->setName($name)),
            );
        }

        $groupB->addRegistration(
            (new Registration())->setPlayer((new Player())->setName('B1')),
        );

        // Act
        $matches = $this->generator->generateForDivision($division);

        // Assert
        self::assertCount(10, $matches);
        self::assertCount(10, $division->getMatches());
        self::assertCount(10, $groupA->getMatches());
        self::assertCount(0, $groupB->getMatches());
    }

    /**
     * @param list<TennisMatch> $matches
     *
     * @return list<string>
     */
    private function roundLabels(array $matches): array
    {
        $labels = [];

        foreach ($matches as $match) {
            $labels[$match->getRoundLabel()] = true;
        }

        return array_keys($labels);
    }

    /**
     * @param list<TennisMatch> $matches
     *
     * @return list<TennisMatch>
     */
    private function byRound(array $matches, int $round): array
    {
        $label = sprintf('Jornada %d', $round);

        return array_values(array_filter(
            $matches,
            static fn (TennisMatch $match): bool => $label === $match->getRoundLabel(),
        ));
    }

    /**
     * @param list<TennisMatch> $matches
     *
     * @return list<string>
     */
    private function pairKeys(array $matches): array
    {
        $keys = [];

        foreach ($matches as $match) {
            $names = [$match->getPlayer1()?->getName(), $match->getPlayer2()?->getName()];
            sort($names);
            $keys[] = implode('-', $names);
        }

        sort($keys);

        return $keys;
    }

    private function createGroup(int $playerCount, string $code = 'A'): TournamentGroup
    {
        $division = (new Division())
            ->setName('Individual masculino')
            ->setTournament(new Tournament());

        $group = (new TournamentGroup())
            ->setName('Grupo '.$code)
            ->setCode($code);

        $division->addGroup($group);

        for ($position = 1; $position <= $playerCount; ++$position) {
            $group->addRegistration(
                (new Registration())->setPlayer((new Player())->setName($code.$position)),
            );
        }

        return $group;
    }
}
