<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Division;
use App\Entity\Payment;
use App\Entity\PrizePayout;
use App\Entity\Registration;
use App\Entity\TennisMatch;
use App\Entity\Tournament;
use App\Entity\TournamentGroup;
use App\Enum\MatchStatus;
use App\Form\TournamentType;
use App\Tournament\ScoringRule;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class TournamentController extends AbstractController
{
    private const TAB_INFO = 'resumen';
    private const TAB_GROUP_STAGE = 'liguilla';
    private const TAB_KNOCKOUT = 'final';

    /**
     * Pestañas de la ficha del torneo: información general y las dos fases con sus partidos.
     *
     * @var list<string>
     */
    private const TABS = [self::TAB_INFO, self::TAB_GROUP_STAGE, self::TAB_KNOCKOUT];

    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    #[Route('/admin/tournaments', name: 'admin_tournament_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/tournament/index.html.twig', [
            'tournaments' => $this->entityManager->getRepository(Tournament::class)->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/admin/tournaments/{id}', name: 'admin_tournament_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id, Request $request): Response
    {
        $tournament = $this->entityManager->find(Tournament::class, $id);

        if (!$tournament instanceof Tournament) {
            throw $this->createNotFoundException(sprintf('Torneo %d no encontrado.', $id));
        }

        $tab = $request->query->getString('tab', self::TAB_INFO);

        if (!in_array($tab, self::TABS, true)) {
            $tab = self::TAB_INFO;
        }

        $matchRepository = $this->entityManager->getRepository(TennisMatch::class);
        $groupStageMatches = $matchRepository->findGroupStageOrdered($tournament);
        $knockoutMatches = $matchRepository->findKnockoutOrdered($tournament);

        return $this->render('admin/tournament/show.html.twig', [
            'tournament' => $tournament,
            'tab' => $tab,
            'divisions' => $this->entityManager->getRepository(Division::class)->findByTournamentOrdered($tournament),
            'groups' => $this->entityManager->getRepository(TournamentGroup::class)->findByTournament($tournament),
            'registrations' => $this->entityManager->getRepository(Registration::class)->findByTournament($tournament),
            'payments' => $this->entityManager->getRepository(Payment::class)->findByTournament($tournament),
            'prizePayouts' => $this->entityManager->getRepository(PrizePayout::class)->findByTournamentOrderedByPosition($tournament),
            'incomeCents' => $this->entityManager->getRepository(Payment::class)->sumAmountByTournament($tournament),
            'group_stage_matches' => $groupStageMatches,
            'knockout_matches' => $knockoutMatches,
            'group_stage_count' => count($groupStageMatches),
            'knockout_count' => count($knockoutMatches),
            'pending_matches' => $this->countPending($groupStageMatches, $knockoutMatches),
            'pending_group_stage' => $this->countPending($groupStageMatches),
            'pending_knockout' => $this->countPending($knockoutMatches),
            'scoring_rule' => ScoringRule::forMatch($tournament),
        ]);
    }

    /**
     * Partidos pendientes de acta en una o varias listas de partidos.
     *
     * @param list<TennisMatch> ...$matchLists
     */
    private function countPending(array ...$matchLists): int
    {
        $pending = 0;

        foreach ($matchLists as $matches) {
            foreach ($matches as $match) {
                if (MatchStatus::PENDING === $match->getStatus()) {
                    ++$pending;
                }
            }
        }

        return $pending;
    }

    #[Route('/admin/tournaments/new', name: 'admin_tournament_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $tournament = $this->createTournament();
        $form = $this->createForm(TournamentType::class, $tournament);

        try {
            $form->handleRequest($request);
        } catch (\DomainException $e) {
            $form->addError(new FormError($e->getMessage()));
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($tournament);
            $this->entityManager->flush();

            $message = sprintf('Torneo «%s» creado.', $tournament->getName());

            return $this->redirectToRoute('admin_tournament_index', ['msg' => $message]);
        }

        return $this->render('admin/tournament/form.html.twig', [
            'form' => $form,
            'tournament' => $tournament,
            'is_edit' => false,
        ]);
    }

    #[Route('/admin/tournaments/{id}/edit', name: 'admin_tournament_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Tournament $tournament): Response
    {
        $form = $this->createForm(TournamentType::class, $tournament);

        try {
            $form->handleRequest($request);
        } catch (\DomainException $e) {
            $form->addError(new FormError($e->getMessage()));
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();

            $message = sprintf('Torneo «%s» actualizado.', $tournament->getName());

            return $this->redirectToRoute('admin_tournament_index', ['msg' => $message]);
        }

        return $this->render('admin/tournament/form.html.twig', [
            'form' => $form,
            'tournament' => $tournament,
            'is_edit' => true,
        ]);
    }

    #[Route('/admin/tournaments/{id}/delete', name: 'admin_tournament_delete', methods: ['POST'])]
    public function delete(Request $request, Tournament $tournament): Response
    {
        if (!$this->isCsrfTokenValid('submit', (string) $request->request->get('_token'))) {
            return $this->redirectToRoute('admin_tournament_index', ['err' => 'Token CSRF no válido.']);
        }

        $name = $tournament->getName();
        $this->entityManager->remove($tournament);
        $this->entityManager->flush();

        return $this->redirectToRoute('admin_tournament_index', [
            'msg' => sprintf('Torneo «%s» eliminado.', $name),
        ]);
    }

    private function createTournament(): Tournament
    {
        $tournament = new Tournament();
        $today = new \DateTimeImmutable('today');

        $tournament
            ->setGroupStageStart($today)
            ->setGroupStageEnd($today)
            ->setKnockoutStart($today)
            ->setKnockoutEnd($today)
            ->setMinMatchesDeadline($today);

        return $tournament;
    }
}
