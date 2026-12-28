<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Registration;
use App\Form\RegistrationType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class RegistrationController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    #[Route('/admin/registrations', name: 'admin_registration_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/registration/index.html.twig', [
            'registrations' => $this->entityManager->getRepository(Registration::class)->findBy([], ['id' => 'ASC']),
        ]);
    }

    #[Route('/admin/registrations/new', name: 'admin_registration_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $registration = new Registration();
        $form = $this->createForm(RegistrationType::class, $registration);

        try {
            $form->handleRequest($request);
        } catch (\DomainException $e) {
            $form->addError(new FormError($e->getMessage()));
        }

        if ($form->isSubmitted() && $form->isValid() && $this->checkUnique($registration, $form)) {
            $this->entityManager->persist($registration);
            $this->entityManager->flush();

            return $this->redirectToRoute('admin_registration_index', [
                'msg' => sprintf('Inscripción de «%s» creada.', $registration->getPlayer()?->getName() ?? '—'),
            ]);
        }

        return $this->render('admin/registration/form.html.twig', [
            'form' => $form,
            'registration' => $registration,
            'is_edit' => false,
        ]);
    }

    #[Route('/admin/registrations/{id}/edit', name: 'admin_registration_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Registration $registration): Response
    {
        $form = $this->createForm(RegistrationType::class, $registration);

        try {
            $form->handleRequest($request);
        } catch (\DomainException $e) {
            $form->addError(new FormError($e->getMessage()));
        }

        if ($form->isSubmitted() && $form->isValid() && $this->checkUnique($registration, $form)) {
            $this->entityManager->flush();

            return $this->redirectToRoute('admin_registration_index', [
                'msg' => sprintf('Inscripción de «%s» actualizada.', $registration->getPlayer()?->getName() ?? '—'),
            ]);
        }

        return $this->render('admin/registration/form.html.twig', [
            'form' => $form,
            'registration' => $registration,
            'is_edit' => true,
        ]);
    }

    #[Route('/admin/registrations/{id}/delete', name: 'admin_registration_delete', methods: ['POST'])]
    public function delete(Request $request, Registration $registration): Response
    {
        if (!$this->isCsrfTokenValid('submit', (string) $request->request->get('_token'))) {
            return $this->redirectToRoute('admin_registration_index', ['err' => 'Token CSRF no válido.']);
        }

        $name = $registration->getPlayer()?->getName() ?? '—';
        $this->entityManager->remove($registration);
        $this->entityManager->flush();

        return $this->redirectToRoute('admin_registration_index', [
            'msg' => sprintf('Inscripción de «%s» eliminada.', $name),
        ]);
    }

    private function checkUnique(Registration $registration, FormInterface $form): bool
    {
        $tournament = $registration->getTournament();
        $player = $registration->getPlayer();

        if (null === $tournament || null === $player) {
            return true;
        }

        $existing = $this->entityManager->getRepository(Registration::class)->findOneBy([
            'tournament' => $tournament,
            'player' => $player,
        ]);

        if (null !== $existing && $existing->getId() !== $registration->getId()) {
            $form->get('player')->addError(new FormError('Este jugador ya está inscrito en ese torneo.'));

            return false;
        }

        return true;
    }
}
