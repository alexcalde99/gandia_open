<?php

declare(strict_types=1);

namespace App\Tournament;

use App\Entity\Division;
use App\Entity\TennisMatch;
use App\Enum\MatchPhase;

/**
 * Estado de las dos fases de una división (liguilla y cuadro eliminatorio) derivado
 * de los partidos ya existentes: no hay dato persistido de fase.
 */
final class DivisionPhaseResolver
{
    public function hasGroupStageMatches(Division $division): bool
    {
        return $this->countGroupStageMatches($division) > 0;
    }

    public function countGroupStageMatches(Division $division): int
    {
        $total = 0;

        foreach ($this->groupStageMatches($division) as $match) {
            ++$total;
        }

        return $total;
    }

    public function countPendingGroupStageMatches(Division $division): int
    {
        $pending = 0;

        foreach ($this->groupStageMatches($division) as $match) {
            if (!$match->isCompleted()) {
                ++$pending;
            }
        }

        return $pending;
    }

    public function hasKnockoutMatches(Division $division): bool
    {
        /** @var TennisMatch $match */
        foreach ($division->getMatches() as $match) {
            if ($match->getPhase()->isKnockout()) {
                return true;
            }
        }

        return false;
    }

    public function isGroupStageComplete(Division $division): bool
    {
        return $this->hasGroupStageMatches($division) && 0 === $this->countPendingGroupStageMatches($division);
    }

    /**
     * @return list<TennisMatch>
     */
    private function groupStageMatches(Division $division): array
    {
        $matches = [];

        /** @var TennisMatch $match */
        foreach ($division->getMatches() as $match) {
            if (MatchPhase::GROUP_STAGE === $match->getPhase()) {
                $matches[] = $match;
            }
        }

        return $matches;
    }
}
