<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Entity\Division;
use App\Entity\Payment;
use App\Entity\Player;
use App\Entity\PrizePayout;
use App\Entity\Registration;
use App\Entity\TennisMatch;
use App\Entity\Tournament;
use App\Entity\TournamentGroup;
use App\Entity\User;
use App\Enum\MatchPhase;
use App\Enum\MatchStatus;
use App\Enum\TournamentFormat;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Routing\RouterInterface;

/**
 * Recorre todas las rutas admin_* con método GET con sesión de administrador.
 *
 * Ejercita controladores, formularios y plantillas (incluido el form theme) sin navegador:
 * es la red que detecta errores que lint:twig y lint:container no ven (form theme ausente,
 * variable inexistente con strict_variables, formulario que no puede construirse, etc.).
 */
final class AdminRoutingTest extends WebTestCase
{
    private const ADMIN_EMAIL = 'admin@gandiaopen.test';

    /**
     * Rutas admin_* con GET que no se recorren:
     *  - admin_login: accesible solo como anónimo.
     *  - admin_logout: invalida la sesión (todo lo posterior perdería la autenticación).
     *
     * @var list<string>
     */
    private const EXCLUDED_ROUTES = ['admin_login', 'admin_logout'];

    private KernelBrowser $client;

    /** @var array<string, int> */
    private array $ids = [];

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $this->resetDatabase($entityManager);
        $this->loadFixtures($entityManager);

        $admin = $entityManager->getRepository(User::class)->findOneBy(['email' => self::ADMIN_EMAIL]);
        self::assertInstanceOf(User::class, $admin, 'El usuario administrador de prueba debe existir.');

        $this->client->loginUser($admin);
    }

    public function testAdminGetRoutesReturnOk(): void
    {
        $router = $this->router();
        $urls = [];

        foreach ($this->adminGetRoutes() as $route => $parameters) {
            $urls[$route] = $router->generate($route, $parameters);
        }

        $failures = [];

        foreach ($urls as $route => $url) {
            $this->client->request('GET', $url);

            $response = $this->client->getResponse();
            $status = $response->getStatusCode();

            if (200 === $status) {
                continue;
            }

            $failures[] = 302 === $status
                ? sprintf('%s (%s) → redirección %d a %s', $route, $url, $status, (string) $response->headers->get('Location'))
                : sprintf('%s (%s) → HTTP %d', $route, $url, $status);
        }

        self::assertSame([], $failures, "Rutas admin GET que no responden 200:\n".implode("\n", $failures));
    }

    public function testTournamentShowTabsReturnOk(): void
    {
        $router = $this->router();
        $failures = [];

        foreach (['resumen', 'liguilla', 'final'] as $tab) {
            $url = $router->generate('admin_tournament_show', [
                'id' => $this->ids['tournament'],
                'tab' => $tab,
            ]);
            $this->client->request('GET', $url);

            $status = $this->client->getResponse()->getStatusCode();

            if (200 !== $status) {
                $failures[] = sprintf('tab=%s (%s) → HTTP %d', $tab, $url, $status);
            }
        }

        self::assertSame([], $failures, "Pestañas de la ficha del torneo que no responden 200:\n".implode("\n", $failures));
    }

    public function testAdminGetRouteListIsExhaustive(): void
    {
        $discovered = [];

        foreach ($this->router()->getRouteCollection()->all() as $name => $route) {
            if (!str_starts_with($name, 'admin_') || in_array($name, self::EXCLUDED_ROUTES, true)) {
                continue;
            }

            $methods = $route->getMethods();

            if ([] === $methods || in_array('GET', $methods, true)) {
                $discovered[] = $name;
            }
        }

        $declared = array_keys($this->adminGetRoutes());

        sort($declared);
        sort($discovered);

        self::assertSame(
            $declared,
            $discovered,
            'La lista adminGetRoutes() está desfasada respecto a las rutas admin_* con GET del router.'
        );
    }

    private function router(): RouterInterface
    {
        return static::getContainer()->get('router');
    }

    /**
     * Recrea el esquema: solo se ejecuta contra una BD de test (*_test.db); si apunta a otra, se omite.
     */
    private function resetDatabase(EntityManagerInterface $entityManager): void
    {
        $params = $entityManager->getConnection()->getParams();
        $path = (string) ($params['path'] ?? '');

        if (!str_contains(basename($path), "_test")) {
            self::markTestSkipped(sprintf(
                "Sin BD de test (*_test.db): se omite para no destruir la BD de desarrollo (actual: %s).",
                $path
            ));
        }

        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $entityManager->getConfiguration()->setUseSchemaEditorApi(true);
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    private function loadFixtures(EntityManagerInterface $entityManager): void
    {
        $admin = (new User())
            ->setEmail(self::ADMIN_EMAIL)
            ->setRoles(['ROLE_ADMIN'])
            ->setPassword('test-no-login');

        $tournament = (new Tournament())
            ->setName('Torneo de prueba')
            ->setEntryFeeAmount(1000)
            ->setGroupStageStart(new \DateTimeImmutable('2026-11-23'))
            ->setGroupStageEnd(new \DateTimeImmutable('2027-01-31'))
            ->setKnockoutStart(new \DateTimeImmutable('2027-02-01'))
            ->setKnockoutEnd(new \DateTimeImmutable('2027-02-21'))
            ->setMinMatchesDeadline(new \DateTimeImmutable('2026-12-31'))
            ->setMinMatchesRequired(4);

        $division = (new Division())
            ->setTournament($tournament)
            ->setName('Cuadro absoluto')
            ->setFormat(TournamentFormat::TWO_GROUPS_TOP8_CROSSOVER)
            ->setQualifiersPerGroup(8)
            ->setBracketSize(16);

        $group = (new TournamentGroup())
            ->setDivision($division)
            ->setName('Grupo A')
            ->setCode('A')
            ->setQualifiersCount(8);

        $player1 = (new Player())->setName('Jugador Uno');
        $player2 = (new Player())->setName('Jugador Dos');

        $registration = (new Registration())
            ->setTournament($tournament)
            ->setPlayer($player1)
            ->setGroup($group);

        $payment = (new Payment())
            ->setRegistration($registration)
            ->setAmount(1000)
            ->setMethod(Payment::METHOD_CASH);

        $payout = (new PrizePayout())
            ->setTournament($tournament)
            ->setPlayer($player1)
            ->setPosition(1)
            ->setPercentage(100)
            ->setAmount(10000)
            ->setPaid(false);

        $match = (new TennisMatch())
            ->setTournament($tournament)
            ->setDivision($division)
            ->setGroup($group)
            ->setPhase(MatchPhase::GROUP_STAGE)
            ->setRoundLabel('Jornada 1')
            ->setPlayer1($player1)
            ->setPlayer2($player2)
            ->setStatus(MatchStatus::PENDING)
            ->setPlayedAt(new \DateTimeImmutable('2026-12-01'));

        $entities = [$admin, $tournament, $division, $group, $player1, $player2, $registration, $payment, $payout, $match];

        foreach ($entities as $entity) {
            $entityManager->persist($entity);
        }

        $entityManager->flush();

        $this->ids = [
            'division' => (int) $division->getId(),
            'group' => (int) $group->getId(),
            'match' => (int) $match->getId(),
            'payment' => (int) $payment->getId(),
            'player' => (int) $player1->getId(),
            'prize_payout' => (int) $payout->getId(),
            'registration' => (int) $registration->getId(),
            'tournament' => (int) $tournament->getId(),
        ];
    }

    /**
     * Rutas admin_* con método GET. Quedan fuera las POST-only (*_delete,
     * admin_match_bracket_generate), que necesitan CSRF y body, y las que
     * declara EXCLUDED_ROUTES.
     *
     * @return array<string, array<string, int>>
     */
    private function adminGetRoutes(): array
    {
        $ids = $this->ids;

        return [
            'admin_dashboard' => [],
            'admin_tournament_index' => [],
            'admin_tournament_new' => [],
            'admin_tournament_edit' => ['id' => $ids['tournament']],
            'admin_tournament_show' => ['id' => $ids['tournament']],
            'admin_division_index' => [],
            'admin_division_new' => [],
            'admin_division_edit' => ['id' => $ids['division']],
            'admin_group_index' => [],
            'admin_group_new' => [],
            'admin_group_edit' => ['id' => $ids['group']],
            'admin_player_index' => [],
            'admin_player_new' => [],
            'admin_player_edit' => ['id' => $ids['player']],
            'admin_profile_edit' => [],
            'admin_registration_index' => [],
            'admin_registration_new' => [],
            'admin_registration_edit' => ['id' => $ids['registration']],
            'admin_payment_index' => [],
            'admin_payment_new' => [],
            'admin_payment_edit' => ['id' => $ids['payment']],
            'admin_prize_payout_index' => [],
            'admin_prize_payout_new' => [],
            'admin_prize_payout_edit' => ['id' => $ids['prize_payout']],
            'admin_match_index' => [],
            'admin_match_new' => [],
            'admin_match_edit' => ['id' => $ids['match']],
            'admin_match_result' => ['id' => $ids['match']],
            'admin_match_bracket' => [],
            'admin_standings_index' => [],
            'admin_standings_show' => ['id' => $ids['group']],
        ];
    }
}
