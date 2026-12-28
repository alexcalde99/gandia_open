<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\PrizePayoutRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Premio asignado a una posición final del torneo.
 */
#[ORM\Entity(repositoryClass: PrizePayoutRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_prize_position_tournament', columns: ['tournament_id', 'position'])]
class PrizePayout
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tournament::class, inversedBy: 'prizePayouts')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tournament $tournament = null;

    /**
     * Jugador premiado (null hasta cerrar el cuadro final).
     */
    #[ORM\ManyToOne(targetEntity: Player::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Player $player = null;

    /**
     * Posición final: 1, 2, 3 o 4.
     */
    #[ORM\Column]
    private int $position = 1;

    /**
     * Porcentaje del bote (40, 30, 20, 10).
     */
    #[ORM\Column]
    private int $percentage = 0;

    /**
     * Importe en céntimos de euro (9200 = 92,00 €).
     */
    #[ORM\Column]
    private int $amount = 0;

    #[ORM\Column]
    private bool $paid = false;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTournament(): ?Tournament
    {
        return $this->tournament;
    }

    public function setTournament(?Tournament $tournament): static
    {
        $this->tournament = $tournament;

        return $this;
    }

    public function getPlayer(): ?Player
    {
        return $this->player;
    }

    public function setPlayer(?Player $player): static
    {
        $this->player = $player;

        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        if ($position < 1) {
            throw new \DomainException('La posición final debe ser mayor que cero.');
        }

        $this->position = $position;

        return $this;
    }

    public function getPercentage(): int
    {
        return $this->percentage;
    }

    public function setPercentage(int $percentage): static
    {
        if ($percentage < 0 || $percentage > 100) {
            throw new \DomainException('El porcentaje del premio debe estar entre 0 y 100.');
        }

        $this->percentage = $percentage;

        return $this;
    }

    public function getAmount(): int
    {
        return $this->amount;
    }

    public function setAmount(int $amount): static
    {
        if ($amount < 0) {
            throw new \DomainException('El importe del premio no puede ser negativo.');
        }

        $this->amount = $amount;

        return $this;
    }

    public function isPaid(): bool
    {
        return $this->paid;
    }

    public function setPaid(bool $paid): static
    {
        $this->paid = $paid;

        return $this;
    }
}
