<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\MatchPhase;
use App\Enum\MatchStatus;
use App\Repository\TennisMatchRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Partido de liguilla o de cuadro final (el nombre evita la palabra reservada Match).
 */
#[ORM\Entity(repositoryClass: TennisMatchRepository::class)]
class TennisMatch
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tournament::class, inversedBy: 'matches')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tournament $tournament = null;

    #[ORM\ManyToOne(targetEntity: Division::class, inversedBy: 'matches')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Division $division = null;

    /**
     * Grupo de liguilla; null en la fase eliminatoria.
     */
    #[ORM\ManyToOne(targetEntity: TournamentGroup::class, inversedBy: 'matches')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?TournamentGroup $group = null;

    #[ORM\Column(enumType: MatchPhase::class)]
    private MatchPhase $phase = MatchPhase::GROUP_STAGE;

    /**
     * Etiqueta de ronda (ej. "Octavo 1", "Semifinal 1").
     */
    #[ORM\Column(length: 60, nullable: true)]
    private ?string $roundLabel = null;

    /**
     * Jugador 1 (local); null mientras la plaza esté por definir en el cuadro.
     */
    #[ORM\ManyToOne(targetEntity: Player::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Player $player1 = null;

    #[ORM\ManyToOne(targetEntity: Player::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Player $player2 = null;

    #[ORM\ManyToOne(targetEntity: Player::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Player $winner = null;

    /**
     * @var Collection<int, MatchSet>
     */
    #[ORM\OneToMany(targetEntity: MatchSet::class, mappedBy: 'match', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['setNumber' => 'ASC'])]
    private Collection $sets;

    #[ORM\Column(enumType: MatchStatus::class)]
    private MatchStatus $status = MatchStatus::PENDING;

    /**
     * True si el 1-1 se resolvió con súper tie-break (a 10 puntos).
     */
    #[ORM\Column]
    private bool $decidedBySuperTieBreak = false;

    /**
     * Puntos de liguilla del jugador 1 (4/3/2/1 según ScoringRule).
     */
    #[ORM\Column(nullable: true)]
    private ?int $player1Points = null;

    #[ORM\Column(nullable: true)]
    private ?int $player2Points = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $playedAt = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $scheduledFrom = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $scheduledTo = null;

    /**
     * Incidencias, lesiones o aplazamientos.
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    /**
     * Partido al que avanza el ganador (cuadro final).
     */
    #[ORM\ManyToOne(targetEntity: self::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?self $nextMatch = null;

    /**
     * Plaza (1 o 2) que ocupa el ganador en el partido siguiente.
     */
    #[ORM\Column(nullable: true)]
    private ?int $nextMatchSlot = null;

    /**
     * Partido al que avanza el perdedor (semifinales -> 3º y 4º puesto).
     */
    #[ORM\ManyToOne(targetEntity: self::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?self $loserNextMatch = null;

    #[ORM\Column(nullable: true)]
    private ?int $loserNextMatchSlot = null;

    public function __construct()
    {
        $this->sets = new ArrayCollection();
    }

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

    public function getDivision(): ?Division
    {
        return $this->division;
    }

    public function setDivision(?Division $division): static
    {
        $this->division = $division;

        return $this;
    }

    public function getGroup(): ?TournamentGroup
    {
        return $this->group;
    }

    public function setGroup(?TournamentGroup $group): static
    {
        $this->group = $group;

        return $this;
    }

    public function getPhase(): MatchPhase
    {
        return $this->phase;
    }

    public function setPhase(MatchPhase $phase): static
    {
        $this->phase = $phase;

        return $this;
    }

    public function getRoundLabel(): ?string
    {
        return $this->roundLabel;
    }

    public function setRoundLabel(?string $roundLabel): static
    {
        $this->roundLabel = $roundLabel;

        return $this;
    }

    public function getPlayer1(): ?Player
    {
        return $this->player1;
    }

    public function setPlayer1(?Player $player1): static
    {
        $this->player1 = $player1;

        return $this;
    }

    public function getPlayer2(): ?Player
    {
        return $this->player2;
    }

    public function setPlayer2(?Player $player2): static
    {
        $this->player2 = $player2;

        return $this;
    }

    public function getWinner(): ?Player
    {
        return $this->winner;
    }

    public function setWinner(?Player $winner): static
    {
        $this->winner = $winner;

        return $this;
    }

    public function getStatus(): MatchStatus
    {
        return $this->status;
    }

    public function setStatus(MatchStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function isCompleted(): bool
    {
        return $this->status->isCompleted();
    }

    public function isDecidedBySuperTieBreak(): bool
    {
        return $this->decidedBySuperTieBreak;
    }

    public function setDecidedBySuperTieBreak(bool $decidedBySuperTieBreak): static
    {
        $this->decidedBySuperTieBreak = $decidedBySuperTieBreak;

        return $this;
    }

    public function getPlayer1Points(): ?int
    {
        return $this->player1Points;
    }

    public function setPlayer1Points(?int $player1Points): static
    {
        $this->player1Points = $player1Points;

        return $this;
    }

    public function getPlayer2Points(): ?int
    {
        return $this->player2Points;
    }

    public function setPlayer2Points(?int $player2Points): static
    {
        $this->player2Points = $player2Points;

        return $this;
    }

    public function getPlayedAt(): ?\DateTimeImmutable
    {
        return $this->playedAt;
    }

    public function setPlayedAt(?\DateTimeImmutable $playedAt): static
    {
        $this->playedAt = $playedAt;

        return $this;
    }

    public function getScheduledFrom(): ?\DateTimeImmutable
    {
        return $this->scheduledFrom;
    }

    public function setScheduledFrom(?\DateTimeImmutable $scheduledFrom): static
    {
        $this->scheduledFrom = $scheduledFrom;

        return $this;
    }

    public function getScheduledTo(): ?\DateTimeImmutable
    {
        return $this->scheduledTo;
    }

    public function setScheduledTo(?\DateTimeImmutable $scheduledTo): static
    {
        $this->scheduledTo = $scheduledTo;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;

        return $this;
    }

    public function getNextMatch(): ?self
    {
        return $this->nextMatch;
    }

    public function setNextMatch(?self $nextMatch): static
    {
        $this->nextMatch = $nextMatch;

        return $this;
    }

    public function getNextMatchSlot(): ?int
    {
        return $this->nextMatchSlot;
    }

    public function setNextMatchSlot(?int $nextMatchSlot): static
    {
        if (null !== $nextMatchSlot && !in_array($nextMatchSlot, [1, 2], true)) {
            throw new \DomainException('El slot del partido siguiente solo puede ser 1 o 2.');
        }

        $this->nextMatchSlot = $nextMatchSlot;

        return $this;
    }

    public function getLoserNextMatch(): ?self
    {
        return $this->loserNextMatch;
    }

    public function setLoserNextMatch(?self $loserNextMatch): static
    {
        $this->loserNextMatch = $loserNextMatch;

        return $this;
    }

    public function getLoserNextMatchSlot(): ?int
    {
        return $this->loserNextMatchSlot;
    }

    public function setLoserNextMatchSlot(?int $loserNextMatchSlot): static
    {
        if (null !== $loserNextMatchSlot && !in_array($loserNextMatchSlot, [1, 2], true)) {
            throw new \DomainException('El slot del partido de consolación solo puede ser 1 o 2.');
        }

        $this->loserNextMatchSlot = $loserNextMatchSlot;

        return $this;
    }

    /**
     * @return Collection<int, MatchSet>
     */
    public function getSets(): Collection
    {
        return $this->sets;
    }

    public function addSet(MatchSet $set): static
    {
        if (!$this->sets->contains($set)) {
            $this->sets->add($set);
            $set->setMatch($this);
        }

        return $this;
    }

    public function removeSet(MatchSet $set): static
    {
        $this->sets->removeElement($set);

        return $this;
    }

    /**
     * Elimina todos los parciales (para re-registrar un resultado).
     */
    public function clearSets(): static
    {
        foreach ($this->sets->toArray() as $set) {
            $this->removeSet($set);
        }

        return $this;
    }

    /**
     * Devuelve el rival de un jugador en este partido, o null si no participa.
     */
    public function getOpponent(Player $player): ?Player
    {
        if ($this->player1 === $player) {
            return $this->player2;
        }

        if ($this->player2 === $player) {
            return $this->player1;
        }

        return null;
    }

    /**
     * Set normal (no súper tie-break) por número, o null si no existe.
     */
    public function getRegularSet(int $setNumber): ?MatchSet
    {
        foreach ($this->sets as $set) {
            if (!$set->isSuperTieBreak() && $set->getSetNumber() === $setNumber) {
                return $set;
            }
        }

        return null;
    }

    /**
     * Súper tie-break del partido, o null si no se disputó.
     */
    public function getSuperTieBreak(): ?MatchSet
    {
        foreach ($this->sets as $set) {
            if ($set->isSuperTieBreak()) {
                return $set;
            }
        }

        return null;
    }
}
