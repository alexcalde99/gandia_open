<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Division;
use App\Entity\Player;
use App\Entity\Registration;
use App\Entity\Tournament;
use App\Entity\TournamentGroup;
use App\Entity\User;
use App\Enum\TournamentFormat;
use App\Tournament\GandiaOpenRoster;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:seed-gandia-open',
    description: 'Crea el usuario administrador y los datos base del Gandia Open 26/27',
)]
final class SeedGandiaOpenCommand extends Command
{
    private const TOURNAMENT_NAME = 'Gandia Open 26/27';
    private const DIVISION_NAME = 'Cuadro absoluto';
    private const QUALIFIERS_PER_GROUP = 8;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('admin-email', null, InputOption::VALUE_REQUIRED, 'Email del usuario administrador', 'admin@gandiaopen.test')
            ->addOption('admin-password', null, InputOption::VALUE_REQUIRED, 'Contraseña del usuario administrador', 'admin1234');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $admin = $this->seedAdmin(
            (string) $input->getOption('admin-email'),
            (string) $input->getOption('admin-password')
        );

        $io->text(sprintf('Usuario administrador: %s (id %d)', $admin->getEmail(), (int) $admin->getId()));

        $existing = $this->entityManager->getRepository(Tournament::class)->findOneBy(['name' => self::TOURNAMENT_NAME]);

        if (null !== $existing) {
            $io->warning(sprintf('El torneo «%s» ya existe; no se crean divisiones, grupos ni inscripciones.', self::TOURNAMENT_NAME));

            return Command::SUCCESS;
        }

        $tournament = $this->createTournament();
        $division = $this->createDivision($tournament);

        $registrations = 0;
        $createdPlayers = 0;

        foreach (GandiaOpenRoster::GROUPS as $code => $names) {
            $group = $this->createGroup($division, sprintf('Grupo %s', $code), $code);

            foreach ($names as $name) {
                $player = $this->entityManager->getRepository(Player::class)->findOneBy(['name' => $name]);

                if (null === $player) {
                    $player = (new Player())->setName($name);
                    $this->entityManager->persist($player);
                    $createdPlayers++;
                }

                $registration = (new Registration())
                    ->setTournament($tournament)
                    ->setPlayer($player)
                    ->setGroup($group);

                $this->entityManager->persist($registration);
                $registrations++;
            }
        }

        $this->entityManager->flush();

        $io->success([
            sprintf('Torneo «%s» creado con la división «%s» y los grupos A y B.', self::TOURNAMENT_NAME, self::DIVISION_NAME),
            sprintf('Jugadores nuevos: %d · inscripciones: %d', $createdPlayers, $registrations),
        ]);

        return Command::SUCCESS;
    }

    private function seedAdmin(string $email, string $plainPassword): User
    {
        $admin = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);

        if (null === $admin) {
            $admin = (new User())->setEmail($email)->setRoles(['ROLE_ADMIN']);
            $admin->setPassword($this->passwordHasher->hashPassword($admin, $plainPassword));
            $this->entityManager->persist($admin);
            $this->entityManager->flush();
        }

        return $admin;
    }

    private function createTournament(): Tournament
    {
        $tournament = (new Tournament())
            ->setName(self::TOURNAMENT_NAME)
            ->setEntryFeeAmount(1000)
            ->setGroupStageStart(new \DateTimeImmutable('2026-11-23'))
            ->setGroupStageEnd(new \DateTimeImmutable('2027-01-31'))
            ->setKnockoutStart(new \DateTimeImmutable('2027-02-01'))
            ->setKnockoutEnd(new \DateTimeImmutable('2027-02-21'))
            ->setMinMatchesDeadline(new \DateTimeImmutable('2026-12-31'))
            ->setMinMatchesRequired(4);

        $this->entityManager->persist($tournament);

        return $tournament;
    }

    private function createDivision(Tournament $tournament): Division
    {
        $division = (new Division())
            ->setTournament($tournament)
            ->setName(self::DIVISION_NAME)
            ->setFormat(TournamentFormat::TWO_GROUPS_TOP8_CROSSOVER)
            ->setQualifiersPerGroup(self::QUALIFIERS_PER_GROUP)
            ->setBracketSize(16);

        $this->entityManager->persist($division);

        return $division;
    }

    private function createGroup(Division $division, string $name, string $code): TournamentGroup
    {
        $group = (new TournamentGroup())
            ->setDivision($division)
            ->setName($name)
            ->setCode($code)
            ->setQualifiersCount(self::QUALIFIERS_PER_GROUP);

        $this->entityManager->persist($group);

        return $group;
    }
}
