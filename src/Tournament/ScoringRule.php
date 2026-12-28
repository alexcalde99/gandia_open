<?php

declare(strict_types=1);

namespace App\Tournament;

use App\Entity\Tournament;

/**
 * Regla de puntuación de la liguilla.
 *
 * Estándar (Opción A): 4 / 3 / 2 / 1.
 * Legacy: 3 / 2 / 1 / 0 (transición desde una regla anterior).
 */
final readonly class ScoringRule
{
    public function __construct(
        public int $straightSetsWin,
        public int $straightSetsLoss,
        public int $superTieBreakWin,
        public int $superTieBreakLoss,
    ) {
    }

    public static function standard(): self
    {
        return new self(4, 1, 3, 2);
    }

    public static function legacy(): self
    {
        return new self(3, 0, 2, 1);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $required = ['straightSetsWin', 'straightSetsLoss', 'superTieBreakWin', 'superTieBreakLoss'];

        foreach ($required as $key) {
            if (!array_key_exists($key, $data)) {
                throw new \DomainException(sprintf('La regla de puntuación no define "%s".', $key));
            }

            if (!is_int($data[$key])) {
                throw new \DomainException(sprintf('La regla de puntuación exige un entero en "%s".', $key));
            }
        }

        return new self(
            (int) $data['straightSetsWin'],
            (int) $data['straightSetsLoss'],
            (int) $data['superTieBreakWin'],
            (int) $data['superTieBreakLoss'],
        );
    }

    /**
     * @return array{straightSetsWin: int, straightSetsLoss: int, superTieBreakWin: int, superTieBreakLoss: int}
     */
    public function toArray(): array
    {
        return [
            'straightSetsWin' => $this->straightSetsWin,
            'straightSetsLoss' => $this->straightSetsLoss,
            'superTieBreakWin' => $this->superTieBreakWin,
            'superTieBreakLoss' => $this->superTieBreakLoss,
        ];
    }

    /**
     * Regla vigente para un partido del torneo.
     *
     * - Sin `scoringRule` configurada: regla estándar.
     * - Con `scoringRule` y sin `scoringEffectiveFrom`: se aplica la regla configurada.
     * - Con `scoringEffectiveFrom`: solo se aplica a los partidos jugados en/después de esa fecha;
     *   los anteriores se liquidan con la regla legacy (transición prospectiva).
     */
    public static function forMatch(Tournament $tournament, ?\DateTimeImmutable $playedAt = null): self
    {
        $configured = $tournament->getScoringRule();

        if (null === $configured) {
            return self::standard();
        }

        $effectiveFrom = $tournament->getScoringEffectiveFrom();

        if (null === $effectiveFrom) {
            return self::fromArray($configured);
        }

        $reference = $playedAt ?? new \DateTimeImmutable();

        return $reference >= $effectiveFrom ? self::fromArray($configured) : self::legacy();
    }
}
