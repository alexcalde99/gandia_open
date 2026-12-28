<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\MatchSet;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class MatchSetType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('setNumber', IntegerType::class, [
                'label' => 'Set',
                'constraints' => [
                    new Assert\NotNull(message: 'Indica el número de set.'),
                    new Assert\Range(min: 1, max: 5),
                ],
            ])
            ->add('player1Games', IntegerType::class, [
                'label' => 'Juegos/puntos jugador 1',
                'constraints' => [
                    new Assert\NotNull(message: 'Indica los juegos del jugador 1.'),
                    new Assert\Range(min: 0, max: 99),
                ],
            ])
            ->add('player2Games', IntegerType::class, [
                'label' => 'Juegos/puntos jugador 2',
                'constraints' => [
                    new Assert\NotNull(message: 'Indica los juegos del jugador 2.'),
                    new Assert\Range(min: 0, max: 99),
                ],
            ])
            ->add('isSuperTieBreak', CheckboxType::class, [
                'label' => 'Súper tie-break',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => MatchSet::class,
        ]);
    }
}
