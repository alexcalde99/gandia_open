<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Payment;
use App\Entity\Registration;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class PaymentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('registration', EntityType::class, [
                'label' => 'Inscripción',
                'class' => Registration::class,
                'placeholder' => 'Selecciona una inscripción',
                'choice_label' => static fn (Registration $registration): string => sprintf(
                    '%s · %s',
                    $registration->getPlayer()?->getName() ?? 'Sin jugador',
                    $registration->getTournament()?->getName() ?? 'Sin torneo'
                ),
                'constraints' => [new Assert\NotNull(message: 'Selecciona una inscripción.')],
            ])
            ->add('amount', IntegerType::class, [
                'label' => 'Importe (céntimos)',
                'help' => '1000 = 10,00 €',
                'constraints' => [
                    new Assert\NotNull(message: 'El importe es obligatorio.'),
                    new Assert\Range(min: 1, max: 100000000, notInRangeMessage: 'El importe debe estar entre {{ min }} y {{ max }} céntimos.'),
                ],
            ])
            ->add('method', ChoiceType::class, [
                'label' => 'Método de pago',
                'choices' => [
                    'Bizum' => Payment::METHOD_BIZUM,
                    'Efectivo' => Payment::METHOD_CASH,
                    'Transferencia' => Payment::METHOD_TRANSFER,
                ],
                'constraints' => [
                    new Assert\NotBlank(message: 'Selecciona un método de pago.'),
                    new Assert\Choice(choices: Payment::METHODS, message: 'Método de pago no válido.'),
                ],
            ])
            ->add('paidAt', DateType::class, [
                'label' => 'Fecha de pago',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'empty_data' => static fn (): \DateTimeImmutable => new \DateTimeImmutable('today'),
                'constraints' => [new Assert\NotNull(message: 'La fecha de pago es obligatoria.')],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Payment::class,
        ]);
    }
}
