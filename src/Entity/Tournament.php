<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TournamentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Edición del torneo (configuración deportiva y económica).
 */
#[ORM\Entity(repositoryClass: TournamentRepository::class)]
class Tournament
{
    public const DEFAULT_PRIZE_PERCENTAGES = [1 => 40, 2 => 30, 3 => 20, 4 => 10];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    private string $name = '';

    /**
     * Cuota de inscripción en céntimos de euro (1000 = 10,00 €).
     */
    #[ORM\Column]
    private int $entryFeeAmount = 0;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $groupStageStart;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $groupStageEnd;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $knockoutStart;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $knockoutEnd;

    /**
     * Fecha tope para acreditar el mínimo de partidos disputados en liguilla.
     */
    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $minMatchesDeadline;

    #[ORM\Column]
    private int $minMatchesRequired = 4;

    /**
     * Porcentaje del bote por posición final (clave = puesto, valor = porcentaje).
     *
     * @var array<int|string, int>
     */
    #[ORM\Column(type: 'json')]
    private array $prizePercentages = self::DEFAULT_PRIZE_PERCENTAGES;

    /**
     * Regla de puntuación de liguilla como array (null = regla estándar vigente).
     *
     * @var array<string, int>|null
     */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $scoringRule = null;

    /**
     * Momento desde el que la regla guardada en scoringRule sustituye a la estándar.
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $scoringEffectiveFrom = null;

    /**
     * @var Collection<int, Division>
     */
    #[ORM\OneToMany(targetEntity: Division::class, mappedBy: 'tournament')]
    private Collection $divisions;

    /**
     * @var Collection<int, Registration>
     */
    #[ORM\OneToMany(targetEntity: Registration::class, mappedBy: 'tournament')]
    private Collection $registrations;

    /**
     * @var Collection<int, TennisMatch>
     */
    #[ORM\OneToMany(targetEntity: TennisMatch::class, mappedBy: 'tournament')]
    private Collection $matches;

    /**
     * @var Collection<int, PrizePayout>
     */
    #[ORM\OneToMany(targetEntity: PrizePayout::class, mappedBy: 'tournament')]
    private Collection $prizePayouts;

    public function __construct()
    {
        $this->divisions = new ArrayCollection();
        $this->registrations = new ArrayCollection();
        $this->matches = new ArrayCollection();
        $this->prizePayouts = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getEntryFeeAmount(): int
    {
        return $this->entryFeeAmount;
    }

    public function setEntryFeeAmount(int $entryFeeAmount): static
    {
        if ($entryFeeAmount < 0) {
            throw new \DomainException('La cuota de inscripción no puede ser negativa.');
        }

        $this->entryFeeAmount = $entryFeeAmount;

        return $this;
    }

    public function getGroupStageStart(): \DateTimeImmutable
    {
        return $this->groupStageStart;
    }

    public function setGroupStageStart(\DateTimeImmutable $groupStageStart): static
    {
        $this->groupStageStart = $groupStageStart;

        return $this;
    }

    public function getGroupStageEnd(): \DateTimeImmutable
    {
        return $this->groupStageEnd;
    }

    public function setGroupStageEnd(\DateTimeImmutable $groupStageEnd): static
    {
        $this->groupStageEnd = $groupStageEnd;

        return $this;
    }

    public function getKnockoutStart(): \DateTimeImmutable
    {
        return $this->knockoutStart;
    }

    public function setKnockoutStart(\DateTimeImmutable $knockoutStart): static
    {
        $this->knockoutStart = $knockoutStart;

        return $this;
    }

    public function getKnockoutEnd(): \DateTimeImmutable
    {
        return $this->knockoutEnd;
    }

    public function setKnockoutEnd(\DateTimeImmutable $knockoutEnd): static
    {
        $this->knockoutEnd = $knockoutEnd;

        return $this;
    }

    public function getMinMatchesDeadline(): \DateTimeImmutable
    {
        return $this->minMatchesDeadline;
    }

    public function setMinMatchesDeadline(\DateTimeImmutable $minMatchesDeadline): static
    {
        $this->minMatchesDeadline = $minMatchesDeadline;

        return $this;
    }

    public function getMinMatchesRequired(): int
    {
        return $this->minMatchesRequired;
    }

    public function setMinMatchesRequired(int $minMatchesRequired): static
    {
        if ($minMatchesRequired < 0) {
            throw new \DomainException('El mínimo de partidos no puede ser negativo.');
        }

        $this->minMatchesRequired = $minMatchesRequired;

        return $this;
    }

    /**
     * @return array<int|string, int>
     */
    public function getPrizePercentages(): array
    {
        return $this->prizePercentages;
    }

    /**
     * @param array<int|string, int> $prizePercentages
     */
    public function setPrizePercentages(array $prizePercentages): static
    {
        if ([] === $prizePercentages) {
            throw new \DomainException('Los porcentajes de premio no pueden estar vacíos.');
        }

        if (100 !== array_sum($prizePercentages)) {
            throw new \DomainException('Los porcentajes de premio deben sumar 100.');
        }

        $this->prizePercentages = $prizePercentages;

        return $this;
    }

    /**
     * @return array<string, int>|null
     */
    public function getScoringRule(): ?array
    {
        return $this->scoringRule;
    }

    /**
     * @param array<string, int>|null $scoringRule
     */
    public function setScoringRule(?array $scoringRule): static
    {
        $this->scoringRule = $scoringRule;

        return $this;
    }

    public function getScoringEffectiveFrom(): ?\DateTimeImmutable
    {
        return $this->scoringEffectiveFrom;
    }

    public function setScoringEffectiveFrom(?\DateTimeImmutable $scoringEffectiveFrom): static
    {
        $this->scoringEffectiveFrom = $scoringEffectiveFrom;

        return $this;
    }

    /**
     * @return Collection<int, Division>
     */
    public function getDivisions(): Collection
    {
        return $this->divisions;
    }

    public function addDivision(Division $division): static
    {
        if (!$this->divisions->contains($division)) {
            $this->divisions->add($division);
            $division->setTournament($this);
        }

        return $this;
    }

    public function removeDivision(Division $division): static
    {
        $this->divisions->removeElement($division);

        return $this;
    }

    /**
     * @return Collection<int, Registration>
     */
    public function getRegistrations(): Collection
    {
        return $this->registrations;
    }

    public function addRegistration(Registration $registration): static
    {
        if (!$this->registrations->contains($registration)) {
            $this->registrations->add($registration);
            $registration->setTournament($this);
        }

        return $this;
    }

    public function removeRegistration(Registration $registration): static
    {
        $this->registrations->removeElement($registration);

        return $this;
    }

    /**
     * @return Collection<int, TennisMatch>
     */
    public function getMatches(): Collection
    {
        return $this->matches;
    }

    public function addMatch(TennisMatch $match): static
    {
        if (!$this->matches->contains($match)) {
            $this->matches->add($match);
            $match->setTournament($this);
        }

        return $this;
    }

    public function removeMatch(TennisMatch $match): static
    {
        $this->matches->removeElement($match);

        return $this;
    }

    /**
     * @return Collection<int, PrizePayout>
     */
    public function getPrizePayouts(): Collection
    {
        return $this->prizePayouts;
    }

    public function addPrizePayout(PrizePayout $prizePayout): static
    {
        if (!$this->prizePayouts->contains($prizePayout)) {
            $this->prizePayouts->add($prizePayout);
            $prizePayout->setTournament($this);
        }

        return $this;
    }

    public function removePrizePayout(PrizePayout $prizePayout): static
    {
        $this->prizePayouts->removeElement($prizePayout);

        return $this;
    }
}
