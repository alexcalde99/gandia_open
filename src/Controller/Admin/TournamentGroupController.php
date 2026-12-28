<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\TournamentGroup;
use App\Form\TournamentGroupType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class TournamentGroupController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    #[Route('/admin/groups', name: 'admin_group_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/group/index.html.twig', [
            'groups' => $this->entityManager->getRepository(TournamentGroup::class)->findBy([], ['id' => 'ASC']),
        ]);
    }

    #[Route('/admin/groups/new', name: 'admin_group_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $group = new TournamentGroup();
        $form = $this->createForm(TournamentGroupType::class, $group);

        try {
            $form->handleRequest($request);
        } catch (\DomainException $e) {
            $form->addError(new FormError($e->getMessage()));
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($group);
            $this->entityManager->flush();

            return $this->redirectToRoute('admin_group_index', [
                'msg' => sprintf('Grupo «%s» creado.', $group->getName()),
            ]);
        }

        return $this->render('admin/group/form.html.twig', [
            'form' => $form,
            'group' => $group,
            'is_edit' => false,
        ]);
    }

    #[Route('/admin/groups/{id}/edit', name: 'admin_group_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, TournamentGroup $group): Response
    {
        $form = $this->createForm(TournamentGroupType::class, $group);

        try {
            $form->handleRequest($request);
        } catch (\DomainException $e) {
            $form->addError(new FormError($e->getMessage()));
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();

            return $this->redirectToRoute('admin_group_index', [
                'msg' => sprintf('Grupo «%s» actualizado.', $group->getName()),
            ]);
        }

        return $this->render('admin/group/form.html.twig', [
            'form' => $form,
            'group' => $group,
            'is_edit' => true,
        ]);
    }

    #[Route('/admin/groups/{id}/delete', name: 'admin_group_delete', methods: ['POST'])]
    public function delete(Request $request, TournamentGroup $group): Response
    {
        if (!$this->isCsrfTokenValid('submit', (string) $request->request->get('_token'))) {
            return $this->redirectToRoute('admin_group_index', ['err' => 'Token CSRF no válido.']);
        }

        $name = $group->getName();
        $this->entityManager->remove($group);
        $this->entityManager->flush();

        return $this->redirectToRoute('admin_group_index', [
            'msg' => sprintf('Grupo «%s» eliminado.', $name),
        ]);
    }
}
