<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\MatchSetRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Parcial de un partido: set normal (games) o súper tie-break (puntos).
 */
#[ORM\Entity(repositoryClass: MatchSetRepository::class)]
class MatchSet
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: TennisMatch::class, inversedBy: 'sets')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?TennisMatch $match = null;

    /**
     * 1, 2 (sets normales) o 3 (súper tie-break).
     */
    #[ORM\Column]
    private int $setNumber = 1;

    /**
     * Games en sets normales o puntos en súper tie-break.
     */
    #[ORM\Column]
    private int $player1Games = 0;

    #[ORM\Column]
    private int $player2Games = 0;

    #[ORM\Column]
    private bool $isSuperTieBreak = false;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMatch(): ?TennisMatch
    {
        return $this->match;
    }

    public function setMatch(?TennisMatch $match): static
    {
        $this->match = $match;

        return $this;
    }

    public function getSetNumber(): int
    {
        return $this->setNumber;
    }

    public function setSetNumber(int $setNumber): static
    {
        if ($setNumber < 1) {
            throw new \DomainException('El número de set debe ser mayor que cero.');
        }

        $this->setNumber = $setNumber;

        return $this;
    }

    public function getPlayer1Games(): int
    {
        return $this->player1Games;
    }

    public function setPlayer1Games(int $player1Games): static
    {
        if ($player1Games < 0) {
            throw new \DomainException('Los games/puntos no pueden ser negativos.');
        }

        $this->player1Games = $player1Games;

        return $this;
    }

    public function getPlayer2Games(): int
    {
        return $this->player2Games;
    }

    public function setPlayer2Games(int $player2Games): static
    {
        if ($player2Games < 0) {
            throw new \DomainException('Los games/puntos no pueden ser negativos.');
        }

        $this->player2Games = $player2Games;

        return $this;
    }

    public function isSuperTieBreak(): bool
    {
        return $this->isSuperTieBreak;
    }

    public function setIsSuperTieBreak(bool $isSuperTieBreak): static
    {
        $this->isSuperTieBreak = $isSuperTieBreak;

        return $this;
    }

    /**
     * Ganador del parcial: 1 (jugador 1), 2 (jugador 2) o 0 si está empatado.
     */
    public function getWinnerSide(): int
    {
        if ($this->player1Games === $this->player2Games) {
            return 0;
        }

        return $this->player1Games > $this->player2Games ? 1 : 2;
    }
}
