<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Player;
use App\Form\PlayerType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class PlayerController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    #[Route('/admin/players', name: 'admin_player_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/player/index.html.twig', [
            'players' => $this->entityManager->getRepository(Player::class)->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/admin/players/new', name: 'admin_player_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $player = new Player();
        $form = $this->createForm(PlayerType::class, $player);

        try {
            $form->handleRequest($request);
        } catch (\DomainException $e) {
            $form->addError(new FormError($e->getMessage()));
        }

        if ($form->isSubmitted() && $form->isValid() && $this->checkUniqueName($player, $form)) {
            $this->entityManager->persist($player);
            $this->entityManager->flush();

            return $this->redirectToRoute('admin_player_index', [
                'msg' => sprintf('Jugador «%s» creado.', $player->getName()),
            ]);
        }

        return $this->render('admin/player/form.html.twig', [
            'form' => $form,
            'player' => $player,
            'is_edit' => false,
        ]);
    }

    #[Route('/admin/players/{id}/edit', name: 'admin_player_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Player $player): Response
    {
        $form = $this->createForm(PlayerType::class, $player);

        try {
            $form->handleRequest($request);
        } catch (\DomainException $e) {
            $form->addError(new FormError($e->getMessage()));
        }

        if ($form->isSubmitted() && $form->isValid() && $this->checkUniqueName($player, $form)) {
            $this->entityManager->flush();

            return $this->redirectToRoute('admin_player_index', [
                'msg' => sprintf('Jugador «%s» actualizado.', $player->getName()),
            ]);
        }

        return $this->render('admin/player/form.html.twig', [
            'form' => $form,
            'player' => $player,
            'is_edit' => true,
        ]);
    }

    #[Route('/admin/players/{id}/delete', name: 'admin_player_delete', methods: ['POST'])]
    public function delete(Request $request, Player $player): Response
    {
        if (!$this->isCsrfTokenValid('submit', (string) $request->request->get('_token'))) {
            return $this->redirectToRoute('admin_player_index', ['err' => 'Token CSRF no válido.']);
        }

        $name = $player->getName();
        $this->entityManager->remove($player);
        $this->entityManager->flush();

        return $this->redirectToRoute('admin_player_index', [
            'msg' => sprintf('Jugador «%s» eliminado.', $name),
        ]);
    }

    private function checkUniqueName(Player $player, FormInterface $form): bool
    {
        $existing = $this->entityManager->getRepository(Player::class)->findOneBy(['name' => $player->getName()]);

        if (null !== $existing && $existing->getId() !== $player->getId()) {
            $form->get('name')->addError(new FormError('Ya existe un jugador con ese nombre.'));

            return false;
        }

        return true;
    }
}
