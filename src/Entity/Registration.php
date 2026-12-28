<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\RegistrationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Inscripción de un jugador en una edición del torneo y su grupo de liguilla.
 */
#[ORM\Entity(repositoryClass: RegistrationRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_registration_tournament_player', columns: ['tournament_id', 'player_id'])]
class Registration
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tournament::class, inversedBy: 'registrations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tournament $tournament = null;

    #[ORM\ManyToOne(targetEntity: Player::class, inversedBy: 'registrations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Player $player = null;

    #[ORM\ManyToOne(targetEntity: TournamentGroup::class, inversedBy: 'registrations')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?TournamentGroup $group = null;

    #[ORM\Column]
    private bool $paid = false;

    /**
     * Partidos de liguilla disputados antes de la fecha tope (minMatchesDeadline).
     */
    #[ORM\Column]
    private int $matchesPlayedBeforeDeadline = 0;

    /**
     * Inscripción descalificada: no computa en la clasificación del grupo.
     */
    #[ORM\Column]
    private bool $isDisqualified = false;

    /**
     * @var Collection<int, Payment>
     */
    #[ORM\OneToMany(targetEntity: Payment::class, mappedBy: 'registration', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $payments;

    public function __construct()
    {
        $this->payments = new ArrayCollection();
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

    public function getPlayer(): ?Player
    {
        return $this->player;
    }

    public function setPlayer(?Player $player): static
    {
        $this->player = $player;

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

    public function isPaid(): bool
    {
        return $this->paid;
    }

    public function setPaid(bool $paid): static
    {
        $this->paid = $paid;

        return $this;
    }

    public function getMatchesPlayedBeforeDeadline(): int
    {
        return $this->matchesPlayedBeforeDeadline;
    }

    public function setMatchesPlayedBeforeDeadline(int $matchesPlayedBeforeDeadline): static
    {
        if ($matchesPlayedBeforeDeadline < 0) {
            throw new \DomainException('Los partidos disputados no pueden ser negativos.');
        }

        $this->matchesPlayedBeforeDeadline = $matchesPlayedBeforeDeadline;

        return $this;
    }

    public function isDisqualified(): bool
    {
        return $this->isDisqualified;
    }

    public function setIsDisqualified(bool $isDisqualified): static
    {
        $this->isDisqualified = $isDisqualified;

        return $this;
    }

    /**
     * @return Collection<int, Payment>
     */
    public function getPayments(): Collection
    {
        return $this->payments;
    }

    public function addPayment(Payment $payment): static
    {
        if (!$this->payments->contains($payment)) {
            $this->payments->add($payment);
            $payment->setRegistration($this);
        }

        return $this;
    }

    public function removePayment(Payment $payment): static
    {
        $this->payments->removeElement($payment);

        return $this;
    }
}
