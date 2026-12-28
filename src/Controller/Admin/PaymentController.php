<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Payment;
use App\Form\PaymentType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class PaymentController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    #[Route('/admin/payments', name: 'admin_payment_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/payment/index.html.twig', [
            'payments' => $this->entityManager->getRepository(Payment::class)->findBy([], ['paidAt' => 'DESC', 'id' => 'DESC']),
        ]);
    }

    #[Route('/admin/payments/new', name: 'admin_payment_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $payment = new Payment();
        $form = $this->createForm(PaymentType::class, $payment);

        try {
            $form->handleRequest($request);
        } catch (\DomainException $e) {
            $form->addError(new FormError($e->getMessage()));
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($payment);
            $this->entityManager->flush();

            return $this->redirectToRoute('admin_payment_index', [
                'msg' => sprintf('Pago de %s € registrado.', number_format($payment->getAmount() / 100, 2, ',', '.')),
            ]);
        }

        return $this->render('admin/payment/form.html.twig', [
            'form' => $form,
            'payment' => $payment,
            'is_edit' => false,
        ]);
    }

    #[Route('/admin/payments/{id}/edit', name: 'admin_payment_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Payment $payment): Response
    {
        $form = $this->createForm(PaymentType::class, $payment);

        try {
            $form->handleRequest($request);
        } catch (\DomainException $e) {
            $form->addError(new FormError($e->getMessage()));
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();

            return $this->redirectToRoute('admin_payment_index', [
                'msg' => sprintf('Pago de %s € actualizado.', number_format($payment->getAmount() / 100, 2, ',', '.')),
            ]);
        }

        return $this->render('admin/payment/form.html.twig', [
            'form' => $form,
            'payment' => $payment,
            'is_edit' => true,
        ]);
    }

    #[Route('/admin/payments/{id}/delete', name: 'admin_payment_delete', methods: ['POST'])]
    public function delete(Request $request, Payment $payment): Response
    {
        if (!$this->isCsrfTokenValid('submit', (string) $request->request->get('_token'))) {
            return $this->redirectToRoute('admin_payment_index', ['err' => 'Token CSRF no válido.']);
        }

        $amount = number_format($payment->getAmount() / 100, 2, ',', '.');
        $this->entityManager->remove($payment);
        $this->entityManager->flush();

        return $this->redirectToRoute('admin_payment_index', [
            'msg' => sprintf('Pago de %s € eliminado.', $amount),
        ]);
    }
}
