<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\User;
use App\Form\AdminProfileType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Edición del perfil del administrador autenticado (nombre, email y contraseña).
 */
#[IsGranted('ROLE_ADMIN')]
final class ProfileController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $userRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly Security $security,
    ) {
    }

    #[Route('/admin/profile', name: 'admin_profile_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $originalEmail = $user->getEmail();
        $form = $this->createForm(AdminProfileType::class, $user);

        try {
            $form->handleRequest($request);
        } catch (\DomainException $e) {
            $form->addError(new FormError($e->getMessage()));
        }

        if ($form->isSubmitted() && $form->isValid() && $this->isEmailUnique($user, $form)) {
            $plainPassword = $form->get('plainPassword')->getData();
            $passwordChanged = \is_string($plainPassword) && '' !== $plainPassword;

            if ($passwordChanged) {
                $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
            }

            $this->entityManager->flush();

            if ($passwordChanged || $user->getEmail() !== $originalEmail) {
                // El email identifica al usuario y la contraseña acaba de cambiar: se pide un nuevo login.
                $this->security->logout(false);

                return $this->redirectToRoute('admin_login', [
                    'msg' => 'Datos actualizados. Inicia sesión de nuevo con tu nuevo correo o contraseña.',
                ]);
            }

            return $this->redirectToRoute('admin_dashboard', [
                'msg' => 'Datos del perfil actualizados.',
            ]);
        }

        return $this->render('admin/profile/form.html.twig', [
            'form' => $form,
        ]);
    }

    /**
     * El email es el identificador de acceso y la columna tiene índice único: se comprueba antes de guardar.
     */
    private function isEmailUnique(User $user, FormInterface $form): bool
    {
        $existing = $this->userRepository->findOneByEmail($user->getEmail());

        if (null !== $existing && $existing->getId() !== $user->getId()) {
            $form->get('email')->addError(new FormError('Ya existe una cuenta con ese correo electrónico.'));

            return false;
        }

        return true;
    }
}
