<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TournamentGroupRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Grupo de liguilla (Grupo A, Grupo B...) de una división.
 */
#[ORM\Entity(repositoryClass: TournamentGroupRepository::class)]
#[ORM\Table(name: 'tournament_group')]
#[ORM\UniqueConstraint(name: 'uniq_group_code_division', columns: ['division_id', 'code'])]
class TournamentGroup
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Division::class, inversedBy: 'groups')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Division $division = null;

    #[ORM\Column(length: 80)]
    private string $name = '';

    #[ORM\Column(length: 8)]
    private string $code = '';

    #[ORM\Column]
    private int $qualifiersCount = 8;

    /**
     * @var Collection<int, Registration>
     */
    #[ORM\OneToMany(targetEntity: Registration::class, mappedBy: 'group')]
    private Collection $registrations;

    /**
     * @var Collection<int, TennisMatch>
     */
    #[ORM\OneToMany(targetEntity: TennisMatch::class, mappedBy: 'group')]
    private Collection $matches;

    public function __construct()
    {
        $this->registrations = new ArrayCollection();
        $this->matches = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = strtoupper($code);

        return $this;
    }

    public function getQualifiersCount(): int
    {
        return $this->qualifiersCount;
    }

    public function setQualifiersCount(int $qualifiersCount): static
    {
        if ($qualifiersCount < 0) {
            throw new \DomainException('El número de clasificados no puede ser negativo.');
        }

        $this->qualifiersCount = $qualifiersCount;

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
            $registration->setGroup($this);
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
            $match->setGroup($this);
        }

        return $this;
    }

    public function removeMatch(TennisMatch $match): static
    {
        $this->matches->removeElement($match);

        return $this;
    }
}
