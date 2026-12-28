<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Player;
use App\Entity\TennisMatch;
use App\Enum\MatchStatus;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class MatchResultType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('status', EnumType::class, [
                'label' => 'Estado',
                'class' => MatchStatus::class,
                'choice_label' => static fn (MatchStatus $status): string => $status->label(),
                'choice_label' => static fn (MatchStatus $status): string => $status->label(),
                'constraints' => [new Assert\NotNull(message: 'Selecciona un estado.')],
            ])
            ->add('winner', EntityType::class, [
                'label' => 'Ganador',
                'class' => Player::class,
                'choice_label' => 'name',
                'required' => false,
                'placeholder' => 'Sin ganador',
            ])
            ->add('playedAt', DateTimeType::class, [
                'label' => 'Fecha de juego',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'required' => false,
            ])
            ->add('decidedBySuperTieBreak', CheckboxType::class, [
                'label' => 'Decidido por súper tie-break',
                'required' => false,
            ])
            ->add('player1Points', IntegerType::class, [
                'label' => 'Puntos jugador 1',
                'required' => false,
                'constraints' => [new Assert\Range(min: 0, max: 999)],
            ])
            ->add('player2Points', IntegerType::class, [
                'label' => 'Puntos jugador 2',
                'required' => false,
                'constraints' => [new Assert\Range(min: 0, max: 999)],
            ])
            ->add('sets', CollectionType::class, [
                'label' => 'Parciales',
                'entry_type' => MatchSetType::class,
                'entry_options' => ['label' => false],
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'prototype' => true,
                'prototype_name' => '__set__',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => TennisMatch::class,
        ]);
    }
}
