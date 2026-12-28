<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Player;
use App\Entity\Registration;
use App\Entity\Tournament;
use App\Entity\TournamentGroup;
use App\Tournament\GandiaOpenRoster;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:sync-gandia-open-roster',
    description: 'Aplica el listado real de jugadores y su grupo al Gandia Open 26/27 ya creado',
)]
final class SyncGandiaOpenRosterCommand extends Command
{
    private const TOURNAMENT_NAME = 'Gandia Open 26/27';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'prune',
            null,
            InputOption::VALUE_NONE,
            'Elimina las inscripciones del torneo que no estén en el listado y los jugadores que se queden sin inscripciones'
        )->addOption(
            'mark-paid',
            null,
            InputOption::VALUE_NONE,
            'Marca como pagadas las inscripciones de los jugadores con ✅ en el listado del club'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $tournament = $this->entityManager->getRepository(Tournament::class)->findOneBy(['name' => self::TOURNAMENT_NAME]);

        if (null === $tournament) {
            $io->error(sprintf('No existe el torneo «%s»; ejecuta antes app:seed-gandia-open.', self::TOURNAMENT_NAME));

            return Command::FAILURE;
        }

        $groups = [];
        $groupRepository = $this->entityManager->getRepository(TournamentGroup::class);

        foreach (array_keys(GandiaOpenRoster::GROUPS) as $code) {
            $group = $groupRepository->findOneBy(['code' => $code]);

            if (null === $group) {
                $io->error(sprintf('No existe el grupo «%s» en el torneo.', $code));

                return Command::FAILURE;
            }

            $groups[$code] = $group;
        }

        $playerRepository = $this->entityManager->getRepository(Player::class);
        $registrationRepository = $this->entityManager->getRepository(Registration::class);

        $createdPlayers = 0;
        $createdRegistrations = 0;
        $movedRegistrations = 0;
        $markedPaid = 0;
        $markPaid = (bool) $input->getOption('mark-paid');

        foreach (GandiaOpenRoster::GROUPS as $code => $names) {
            foreach ($names as $name) {
                $player = $playerRepository->findOneBy(['name' => $name]);
                $isNewPlayer = null === $player;

                if ($isNewPlayer) {
                    $player = (new Player())->setName($name);
                    $this->entityManager->persist($player);
                    $createdPlayers++;
                }

                $registration = $isNewPlayer ? null : $registrationRepository->findOneBy([
                    'tournament' => $tournament,
                    'player' => $player,
                ]);

                if (null === $registration) {
                    $registration = (new Registration())
                        ->setTournament($tournament)
                        ->setPlayer($player);
                    $this->entityManager->persist($registration);
                    $createdRegistrations++;
                } elseif ($registration->getGroup()?->getId() !== $groups[$code]->getId()) {
                    $movedRegistrations++;
                }

                if ($markPaid && GandiaOpenRoster::isPaid($name) && !$registration->isPaid()) {
                    $registration->setPaid(true);
                    $markedPaid++;
                }

                $registration->setGroup($groups[$code]);
            }
        }

        $this->entityManager->flush();

        $removed = $this->pruneRegistrations($tournament, (bool) $input->getOption('prune'), $io);

        $io->success([
            sprintf(
                'Jugadores nuevos: %d · inscripciones nuevas: %d · inscripciones cambiadas de grupo: %d · marcadas como pagadas: %d',
                $createdPlayers,
                $createdRegistrations,
                $movedRegistrations,
                $markedPaid
            ),
            sprintf('Inscripciones eliminadas: %d · jugadores eliminados: %d', $removed['registrations'], $removed['players']),
        ]);

        return Command::SUCCESS;
    }

    /**
     * @return array{registrations: int, players: int}
     */
    private function pruneRegistrations(Tournament $tournament, bool $prune, SymfonyStyle $io): array
    {
        $empty = ['registrations' => 0, 'players' => 0];
        $registrationRepository = $this->entityManager->getRepository(Registration::class);
        $rosterNames = GandiaOpenRoster::playerNames();
        $outside = [];
        $names = [];

        foreach ($registrationRepository->findBy(['tournament' => $tournament]) as $registration) {
            $name = $registration->getPlayer()?->getName();

            if (null !== $name && in_array($name, $rosterNames, true)) {
                continue;
            }

            $outside[] = $registration;
            $names[] = (string) $name;
        }

        if ([] === $outside) {
            return $empty;
        }

        if (!$prune) {
            $io->note(sprintf(
                'Inscripciones fuera del listado (%d): %s. Usa --prune para eliminarlas.',
                count($outside),
                implode(', ', $names)
            ));

            return $empty;
        }

        $players = [];

        foreach ($outside as $registration) {
            $player = $registration->getPlayer();

            if (null !== $player && null !== $player->getId()) {
                $players[$player->getId()] = $player;
            }

            $this->entityManager->remove($registration);
        }

        $this->entityManager->flush();

        $removedPlayers = 0;

        foreach ($players as $player) {
            if (0 === $registrationRepository->count(['player' => $player])) {
                $this->entityManager->remove($player);
                $removedPlayers++;
            }
        }

        $this->entityManager->flush();

        return ['registrations' => count($outside), 'players' => $removedPlayers];
    }
}
