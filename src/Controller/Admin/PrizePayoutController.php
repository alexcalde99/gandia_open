<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\PrizePayout;
use App\Form\PrizePayoutType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class PrizePayoutController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    #[Route('/admin/prize-payouts', name: 'admin_prize_payout_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/prize_payout/index.html.twig', [
            'payouts' => $this->entityManager->getRepository(PrizePayout::class)->findBy([], ['position' => 'ASC', 'id' => 'ASC']),
        ]);
    }

    #[Route('/admin/prize-payouts/new', name: 'admin_prize_payout_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $payout = new PrizePayout();
        $form = $this->createForm(PrizePayoutType::class, $payout);

        try {
            $form->handleRequest($request);
        } catch (\DomainException $e) {
            $form->addError(new FormError($e->getMessage()));
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($payout);
            $this->entityManager->flush();

            return $this->redirectToRoute('admin_prize_payout_index', [
                'msg' => sprintf('Premio de la posición %d registrado.', $payout->getPosition()),
            ]);
        }

        return $this->render('admin/prize_payout/form.html.twig', [
            'form' => $form,
            'payout' => $payout,
            'is_edit' => false,
        ]);
    }

    #[Route('/admin/prize-payouts/{id}/edit', name: 'admin_prize_payout_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, PrizePayout $payout): Response
    {
        $form = $this->createForm(PrizePayoutType::class, $payout);

        try {
            $form->handleRequest($request);
        } catch (\DomainException $e) {
            $form->addError(new FormError($e->getMessage()));
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();

            return $this->redirectToRoute('admin_prize_payout_index', [
                'msg' => sprintf('Premio de la posición %d actualizado.', $payout->getPosition()),
            ]);
        }

        return $this->render('admin/prize_payout/form.html.twig', [
            'form' => $form,
            'payout' => $payout,
            'is_edit' => true,
        ]);
    }

    #[Route('/admin/prize-payouts/{id}/delete', name: 'admin_prize_payout_delete', methods: ['POST'])]
    public function delete(Request $request, PrizePayout $payout): Response
    {
        if (!$this->isCsrfTokenValid('submit', (string) $request->request->get('_token'))) {
            return $this->redirectToRoute('admin_prize_payout_index', ['err' => 'Token CSRF no válido.']);
        }

        $position = $payout->getPosition();
        $this->entityManager->remove($payout);
        $this->entityManager->flush();

        return $this->redirectToRoute('admin_prize_payout_index', [
            'msg' => sprintf('Premio de la posición %d eliminado.', $position),
        ]);
    }
}
