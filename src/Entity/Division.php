<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\TournamentFormat;
use App\Repository\DivisionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * División (categoría) de un torneo: agrupa grupos y partidos con un formato concreto.
 */
#[ORM\Entity(repositoryClass: DivisionRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_division_name_tournament', columns: ['tournament_id', 'name'])]
class Division
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tournament::class, inversedBy: 'divisions')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Tournament $tournament = null;

    #[ORM\Column(length: 80)]
    private string $name = '';

    #[ORM\Column(enumType: TournamentFormat::class)]
    private TournamentFormat $format = TournamentFormat::TWO_GROUPS_TOP8_CROSSOVER;

    /**
     * Clasificados por grupo al cuadro final.
     */
    #[ORM\Column]
    private int $qualifiersPerGroup = 8;

    /**
     * Tamaño del cuadro final (16 = octavos, cuartos, semifinales y final).
     */
    #[ORM\Column]
    private int $bracketSize = 16;

    /**
     * @var Collection<int, TournamentGroup>
     */
    #[ORM\OneToMany(targetEntity: TournamentGroup::class, mappedBy: 'division')]
    private Collection $groups;

    /**
     * @var Collection<int, TennisMatch>
     */
    #[ORM\OneToMany(targetEntity: TennisMatch::class, mappedBy: 'division')]
    private Collection $matches;

    public function __construct()
    {
        $this->groups = new ArrayCollection();
        $this->matches = new ArrayCollection();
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

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getFormat(): TournamentFormat
    {
        return $this->format;
    }

    public function setFormat(TournamentFormat $format): static
    {
        $this->format = $format;

        return $this;
    }

    public function getQualifiersPerGroup(): int
    {
        return $this->qualifiersPerGroup;
    }

    public function setQualifiersPerGroup(int $qualifiersPerGroup): static
    {
        if ($qualifiersPerGroup < 1) {
            throw new \DomainException('Debe haber al menos un clasificado por grupo.');
        }

        $this->qualifiersPerGroup = $qualifiersPerGroup;

        return $this;
    }

    public function getBracketSize(): int
    {
        return $this->bracketSize;
    }

    public function setBracketSize(int $bracketSize): static
    {
        if ($bracketSize < 2 || 0 !== $bracketSize % 2) {
            throw new \DomainException('El tamaño del cuadro final debe ser par y mayor que 1.');
        }

        $this->bracketSize = $bracketSize;

        return $this;
    }

    /**
     * @return Collection<int, TournamentGroup>
     */
    public function getGroups(): Collection
    {
        return $this->groups;
    }

    public function addGroup(TournamentGroup $group): static
    {
        if (!$this->groups->contains($group)) {
            $this->groups->add($group);
            $group->setDivision($this);
        }

        return $this;
    }

    public function removeGroup(TournamentGroup $group): static
    {
        $this->groups->removeElement($group);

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
            $match->setDivision($this);
        }

        return $this;
    }

    public function removeMatch(TennisMatch $match): static
    {
        $this->matches->removeElement($match);

        return $this;
    }
}
