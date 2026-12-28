<?php

declare(strict_types=1);

namespace App\Tournament;

use App\Entity\Division;
use App\Entity\Player;
use App\Entity\TennisMatch;
use App\Enum\TournamentFormat;

interface BracketGeneratorInterface
{
    public function supports(TournamentFormat $format): bool;

    /**
     * Crea el cuadro eliminatorio enlazado y con los cruces ya poblados.
     *
     * @param array<string, list<Player>> $rankingsByGroupCode clasificados por código de grupo ("A", "B") en orden de posición
     *
     * @return list<TennisMatch> todos los partidos creados del cuadro
     */
    public function generate(Division $division, array $rankingsByGroupCode): array;
}
