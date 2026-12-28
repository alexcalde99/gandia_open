<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Division;
use App\Entity\Player;
use App\Entity\TennisMatch;
use App\Entity\TournamentGroup;
use App\Enum\MatchPhase;
use App\Enum\MatchStatus;
use App\Form\MatchResultType;
use App\Form\TennisMatchType;
use App\Tournament\DivisionPhaseResolver;
use App\Tournament\GroupStageRoundRobinGenerator;
use App\Tournament\MatchPointsCalculator;
use App\Tournament\ScoringRule;
use App\Tournament\StandingsCalculator;
use App\Tournament\StandingRow;
use App\Tournament\TennisMatchScoreValidator;
use App\Tournament\TwoGroupsTop8CrossoverGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class MatchController extends AbstractController
{
    private const PHASE_GROUP_STAGE = 'liguilla';
    private const PHASE_KNOCKOUT = 'final';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly TennisMatchScoreValidator $scoreValidator,
        private readonly MatchPointsCalculator $pointsCalculator,
    ) {
    }

    #[Route('/admin/matches', name: 'admin_match_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $repository = $this->entityManager->getRepository(TennisMatch::class);

        $groupStageMatches = $repository->findGroupStageOrdered();
        $knockoutMatches = $repository->findKnockoutOrdered();

        $phase = $request->query->getString('fase', self::PHASE_GROUP_STAGE);

        if (!in_array($phase, [self::PHASE_GROUP_STAGE, self::PHASE_KNOCKOUT], true)) {
            $phase = self::PHASE_GROUP_STAGE;
        }

        $isKnockout = self::PHASE_KNOCKOUT === $phase;

        return $this->render('admin/match/index.html.twig', [
            'phase' => $phase,
            'is_knockout' => $isKnockout,
            'matches' => $isKnockout ? $knockoutMatches : $groupStageMatches,
            'group_stage_count' => count($groupStageMatches),
            'knockout_count' => count($knockoutMatches),
        ]);
    }

    #[Route('/admin/matches/new', name: 'admin_match_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $match = new TennisMatch();
        $form = $this->createForm(TennisMatchType::class, $match);

        try {
            $form->handleRequest($request);
        } catch (\DomainException $e) {
            $form->addError(new FormError($e->getMessage()));
        }

        if ($form->isSubmitted() && $form->isValid() && $this->checkTournamentMatchesDivision($match, $form)) {
            $this->entityManager->persist($match);
            $this->entityManager->flush();

            return $this->redirectToRoute('admin_match_index', [
                'fase' => $this->phaseQueryParam($match),
                'msg' => sprintf('Partido #%d creado.', (int) $match->getId()),
            ]);
        }

        return $this->render('admin/match/form.html.twig', [
            'form' => $form,
            'match' => $match,
            'is_edit' => false,
        ]);
    }

    #[Route('/admin/matches/{id}/edit', name: 'admin_match_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, TennisMatch $match): Response
    {
        $form = $this->createForm(TennisMatchType::class, $match);

        try {
            $form->handleRequest($request);
        } catch (\DomainException $e) {
            $form->addError(new FormError($e->getMessage()));
        }

        if ($form->isSubmitted() && $form->isValid() && $this->checkTournamentMatchesDivision($match, $form)) {
            $this->entityManager->flush();

            return $this->redirectToRoute('admin_match_index', [
                'fase' => $this->phaseQueryParam($match),
                'msg' => sprintf('Partido #%d actualizado.', (int) $match->getId()),
            ]);
        }

        return $this->render('admin/match/form.html.twig', [
            'form' => $form,
            'match' => $match,
            'is_edit' => true,
        ]);
    }

    #[Route('/admin/matches/{id}/result', name: 'admin_match_result', methods: ['GET', 'POST'])]
    public function result(Request $request, TennisMatch $match): Response
    {
        $form = $this->createForm(MatchResultType::class, $match);

        try {
            $form->handleRequest($request);
        } catch (\DomainException $e) {
            $form->addError(new FormError($e->getMessage()));
        }

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->applyResult($match);
                $this->entityManager->flush();

                return $this->redirectToRoute('admin_match_index', [
                    'fase' => $this->phaseQueryParam($match),
                    'msg' => sprintf('Resultado del partido #%d guardado.', (int) $match->getId()),
                ]);
            } catch (\DomainException $e) {
                $form->addError(new FormError($e->getMessage()));
            }
        }

        return $this->render('admin/match/result.html.twig', [
            'form' => $form,
            'match' => $match,
        ]);
    }

    #[Route('/admin/matches/{id}/delete', name: 'admin_match_delete', methods: ['POST'])]
    public function delete(Request $request, TennisMatch $match): Response
    {
        $phase = $this->phaseQueryParam($match);

        if (!$this->isCsrfTokenValid('submit', (string) $request->request->get('_token'))) {
            return $this->redirectToRoute('admin_match_index', [
                'fase' => $phase,
                'err' => 'Token CSRF no válido.',
            ]);
        }

        $id = (int) $match->getId();
        $this->entityManager->remove($match);
        $this->entityManager->flush();

        return $this->redirectToRoute('admin_match_index', [
            'fase' => $phase,
            'msg' => sprintf('Partido #%d eliminado.', $id),
        ]);
    }

    /**
     * Pestaña del listado («liguilla» o «final») a la que volver tras una acción sobre el partido.
     */
    private function phaseQueryParam(TennisMatch $match): string
    {
        return $match->getPhase()->isKnockout() ? self::PHASE_KNOCKOUT : self::PHASE_GROUP_STAGE;
    }

    #[Route('/admin/matches/group-stage', name: 'admin_match_group_stage', methods: ['GET'])]
    public function groupStage(TwoGroupsTop8CrossoverGenerator $generator): Response
    {
        $divisions = array_values(array_filter(
            $this->entityManager->getRepository(Division::class)->findBy([], ['id' => 'ASC']),
            static fn (Division $division): bool => $generator->supports($division->getFormat())
        ));

        return $this->render('admin/match/group-stage.html.twig', [
            'divisions' => $divisions,
        ]);
    }

    #[Route('/admin/matches/group-stage', name: 'admin_match_group_stage_generate', methods: ['POST'])]
    public function generateGroupStage(
        Request $request,
        GroupStageRoundRobinGenerator $generator,
        TwoGroupsTop8CrossoverGenerator $bracketGenerator,
    ): Response {
        if (!$this->isCsrfTokenValid('submit', (string) $request->request->get('_token'))) {
            return $this->redirectToRoute('admin_match_group_stage', ['err' => 'Token CSRF no válido.']);
        }

        $group = $this->entityManager->getRepository(TournamentGroup::class)->find((int) $request->request->get('group'));

        if (!$group instanceof TournamentGroup) {
            return $this->redirectToRoute('admin_match_group_stage', ['err' => 'Selecciona un grupo válido.']);
        }

        $division = $group->getDivision();

        if (!$division instanceof Division) {
            return $this->redirectToRoute('admin_match_group_stage', [
                'err' => sprintf('El grupo «%s» no pertenece a ninguna división.', $group->getName()),
            ]);
        }

        if (null === $division->getTournament()) {
            return $this->redirectToRoute('admin_match_group_stage', [
                'err' => sprintf('La división «%s» no pertenece a ningún torneo.', $division->getName()),
            ]);
        }

        if (!$bracketGenerator->supports($division->getFormat())) {
            return $this->redirectToRoute('admin_match_group_stage', [
                'err' => sprintf('El formato de la división «%s» no admite liguilla.', $division->getName()),
            ]);
        }

        $existing = $this->countGroupStageMatches($group);

        if ($existing > 0) {
            return $this->redirectToRoute('admin_match_group_stage', [
                'err' => sprintf('El grupo «%s» ya tiene %d partidos de liguilla.', $group->getName(), $existing),
            ]);
        }

        try {
            $matches = $generator->generateForGroup($group);

            foreach ($matches as $match) {
                $this->entityManager->persist($match);
            }

            $this->entityManager->flush();
        } catch (\DomainException $e) {
            return $this->redirectToRoute('admin_match_group_stage', ['err' => $e->getMessage()]);
        }

        $jornadas = [];

        foreach ($matches as $match) {
            $jornadas[(string) $match->getRoundLabel()] = true;
        }

        return $this->redirectToRoute('admin_match_group_stage', [
            'msg' => sprintf(
                'Liguilla del grupo «%s» generada: %d partidos en %d jornadas.',
                $group->getName(),
                count($matches),
                count($jornadas)
            ),
        ]);
    }

    #[Route('/admin/matches/bracket', name: 'admin_match_bracket', methods: ['GET'])]
    public function bracket(TwoGroupsTop8CrossoverGenerator $generator): Response
    {
        $divisions = array_values(array_filter(
            $this->entityManager->getRepository(Division::class)->findBy([], ['id' => 'ASC']),
            static fn (Division $division): bool => $generator->supports($division->getFormat())
        ));

        return $this->render('admin/match/bracket.html.twig', [
            'divisions' => $divisions,
        ]);
    }

    #[Route('/admin/matches/bracket', name: 'admin_match_bracket_generate', methods: ['POST'])]
    public function generateBracket(
        Request $request,
        TwoGroupsTop8CrossoverGenerator $generator,
        StandingsCalculator $standingsCalculator,
        DivisionPhaseResolver $resolver,
    ): Response {
        if (!$this->isCsrfTokenValid('submit', (string) $request->request->get('_token'))) {
            return $this->redirectToRoute('admin_match_bracket', ['err' => 'Token CSRF no válido.']);
        }

        $division = $this->entityManager->getRepository(Division::class)->find((int) $request->request->get('division'));

        if (!$division instanceof Division) {
            return $this->redirectToRoute('admin_match_bracket', ['err' => 'Selecciona una división válida.']);
        }

        if ($resolver->hasKnockoutMatches($division)) {
            return $this->redirectToRoute('admin_match_bracket', [
                'err' => sprintf('La división «%s» ya tiene un cuadro generado.', $division->getName()),
            ]);
        }

        if (!$resolver->hasGroupStageMatches($division)) {
            return $this->redirectToRoute('admin_match_bracket', [
                'err' => sprintf(
                    'La liguilla de «%s» todavía no está generada: genera la liguilla antes de crear el cuadro.',
                    $division->getName()
                ),
            ]);
        }

        $pendingGroupStage = $resolver->countPendingGroupStageMatches($division);

        try {
            $rankings = [];

            foreach ($division->getGroups() as $group) {
                $rows = $standingsCalculator->calculate($group);
                $rankings[$group->getCode()] = array_map(
                    static fn (StandingRow $row): Player => $row->player,
                    $rows
                );
            }

            $matches = $generator->generate($division, $rankings);

            foreach ($matches as $match) {
                $this->entityManager->persist($match);
            }

            $this->entityManager->flush();
        } catch (\DomainException $e) {
            return $this->redirectToRoute('admin_match_bracket', ['err' => $e->getMessage()]);
        }

        $message = sprintf('Cuadro de «%s» generado con %d partidos.', $division->getName(), count($matches));

        if ($pendingGroupStage > 0) {
            $message = sprintf(
                'Cuadro de «%s» generado con %d partidos: la liguilla tiene %d partidos pendientes, así que los cruces se asignan con la clasificación actual y no se recalculan después.',
                $division->getName(),
                count($matches),
                $pendingGroupStage
            );
        }

        return $this->redirectToRoute('admin_match_index', [
            'fase' => self::PHASE_KNOCKOUT,
            'msg' => $message,
        ]);
    }

    private function applyResult(TennisMatch $match): void
    {
        if (MatchStatus::PENDING === $match->getStatus()) {
            $match->setWinner(null);
            $match->setPlayer1Points(null);
            $match->setPlayer2Points(null);

            return;
        }

        $this->scoreValidator->validate($match);

        $tournament = $match->getTournament();

        if (null === $tournament) {
            throw new \DomainException('El partido no pertenece a ningún torneo.');
        }

        $this->pointsCalculator->apply($match, ScoringRule::forMatch($tournament, $match->getPlayedAt()));
        $this->propagateResult($match);
    }

    private function propagateResult(TennisMatch $match): void
    {
        $winner = $match->getWinner();

        if (null === $winner) {
            return;
        }

        $nextMatch = $match->getNextMatch();

        if (null !== $nextMatch && null === $nextMatch->getWinner()) {
            if (1 === $match->getNextMatchSlot()) {
                $nextMatch->setPlayer1($winner);
            }

            if (2 === $match->getNextMatchSlot()) {
                $nextMatch->setPlayer2($winner);
            }
        }

        $loserNextMatch = $match->getLoserNextMatch();

        if (null === $loserNextMatch || null !== $loserNextMatch->getWinner()) {
            return;
        }

        $loser = $winner === $match->getPlayer1() ? $match->getPlayer2() : $match->getPlayer1();

        if (null === $loser) {
            return;
        }

        if (1 === $match->getLoserNextMatchSlot()) {
            $loserNextMatch->setPlayer1($loser);
        }

        if (2 === $match->getLoserNextMatchSlot()) {
            $loserNextMatch->setPlayer2($loser);
        }
    }

    private function checkTournamentMatchesDivision(TennisMatch $match, FormInterface $form): bool
    {
        $tournamentId = $match->getTournament()?->getId();
        $divisionTournamentId = $match->getDivision()?->getTournament()?->getId();

        if (null !== $tournamentId && null !== $divisionTournamentId && $tournamentId !== $divisionTournamentId) {
            $form->get('division')->addError(new FormError('La división seleccionada no pertenece al torneo.'));

            return false;
        }

        return true;
    }

    private function countGroupStageMatches(TournamentGroup $group): int
    {
        $total = 0;

        foreach ($group->getMatches() as $match) {
            if (MatchPhase::GROUP_STAGE === $match->getPhase()) {
                ++$total;
            }
        }

        return $total;
    }
}

