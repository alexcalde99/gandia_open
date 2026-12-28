<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\TournamentGroup;
use App\Tournament\StandingsCalculator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class StandingsController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly StandingsCalculator $standingsCalculator,
    ) {
    }

    #[Route('/admin/standings', name: 'admin_standings_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/standings/index.html.twig', [
            'groups' => $this->entityManager->getRepository(TournamentGroup::class)->findBy([], ['id' => 'ASC']),
        ]);
    }

    #[Route('/admin/standings/{id}', name: 'admin_standings_show', methods: ['GET'])]
    public function show(TournamentGroup $group): Response
    {
        $rows = [];
        $error = null;

        try {
            $rows = $this->standingsCalculator->calculate($group);
        } catch (\DomainException $e) {
            $error = $e->getMessage();
        }

        return $this->render('admin/standings/show.html.twig', [
            'group' => $group,
            'rows' => $rows,
            'error' => $error,
        ]);
    }
}
