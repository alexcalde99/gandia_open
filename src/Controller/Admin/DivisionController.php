<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Division;
use App\Form\DivisionType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class DivisionController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    #[Route('/admin/divisions', name: 'admin_division_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/division/index.html.twig', [
            'divisions' => $this->entityManager->getRepository(Division::class)->findBy([], ['id' => 'ASC']),
        ]);
    }

    #[Route('/admin/divisions/new', name: 'admin_division_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $division = new Division();
        $form = $this->createForm(DivisionType::class, $division);

        try {
            $form->handleRequest($request);
        } catch (\DomainException $e) {
            $form->addError(new FormError($e->getMessage()));
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($division);
            $this->entityManager->flush();

            return $this->redirectToRoute('admin_division_index', [
                'msg' => sprintf('División «%s» creada.', $division->getName()),
            ]);
        }

        return $this->render('admin/division/form.html.twig', [
            'form' => $form,
            'division' => $division,
            'is_edit' => false,
        ]);
    }

    #[Route('/admin/divisions/{id}/edit', name: 'admin_division_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Division $division): Response
    {
        $form = $this->createForm(DivisionType::class, $division);

        try {
            $form->handleRequest($request);
        } catch (\DomainException $e) {
            $form->addError(new FormError($e->getMessage()));
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();

            return $this->redirectToRoute('admin_division_index', [
                'msg' => sprintf('División «%s» actualizada.', $division->getName()),
            ]);
        }

        return $this->render('admin/division/form.html.twig', [
            'form' => $form,
            'division' => $division,
            'is_edit' => true,
        ]);
    }

    #[Route('/admin/divisions/{id}/delete', name: 'admin_division_delete', methods: ['POST'])]
    public function delete(Request $request, Division $division): Response
    {
        if (!$this->isCsrfTokenValid('submit', (string) $request->request->get('_token'))) {
            return $this->redirectToRoute('admin_division_index', ['err' => 'Token CSRF no válido.']);
        }

        $name = $division->getName();
        $this->entityManager->remove($division);
        $this->entityManager->flush();

        return $this->redirectToRoute('admin_division_index', [
            'msg' => sprintf('División «%s» eliminada.', $name),
        ]);
    }
}
