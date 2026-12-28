<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Player;
use App\Entity\PrizePayout;
use App\Entity\Tournament;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class PrizePayoutType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('tournament', EntityType::class, [
                'label' => 'Torneo',
                'class' => Tournament::class,
                'choice_label' => 'name',
                'placeholder' => 'Selecciona un torneo',
                'constraints' => [new Assert\NotNull(message: 'Selecciona un torneo.')],
            ])
            ->add('player', EntityType::class, [
                'label' => 'Jugador',
                'class' => Player::class,
                'choice_label' => 'name',
                'placeholder' => 'Selecciona un jugador',
                'constraints' => [new Assert\NotNull(message: 'Selecciona un jugador.')],
            ])
            ->add('position', IntegerType::class, [
                'label' => 'Posición',
                'constraints' => [
                    new Assert\NotNull(message: 'La posición es obligatoria.'),
                    new Assert\Range(min: 1, max: 20),
                ],
            ])
            ->add('percentage', IntegerType::class, [
                'label' => 'Porcentaje (%)',
                'constraints' => [
                    new Assert\NotNull(message: 'El porcentaje es obligatorio.'),
                    new Assert\Range(min: 0, max: 100),
                ],
            ])
            ->add('amount', IntegerType::class, [
                'label' => 'Importe (céntimos)',
                'help' => '1000 = 10,00 €',
                'constraints' => [
                    new Assert\NotNull(message: 'El importe es obligatorio.'),
                    new Assert\Range(min: 0, max: 100000000),
                ],
            ])
            ->add('paid', CheckboxType::class, [
                'label' => 'Premio pagado',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PrizePayout::class,
        ]);
    }
}
