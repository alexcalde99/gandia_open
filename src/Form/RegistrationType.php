<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Player;
use App\Entity\Registration;
use App\Entity\Tournament;
use App\Entity\TournamentGroup;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class RegistrationType extends AbstractType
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
            ->add('group', EntityType::class, [
                'label' => 'Grupo',
                'class' => TournamentGroup::class,
                'required' => false,
                'placeholder' => 'Sin grupo',
                'choice_label' => static fn (TournamentGroup $group): string => sprintf(
                    '%s · %s · %s',
                    $group->getDivision()?->getTournament()?->getName() ?? 'Sin torneo',
                    $group->getDivision()?->getName() ?? 'Sin división',
                    $group->getName()
                ),
            ])
            ->add('paid', CheckboxType::class, [
                'label' => 'Inscripción pagada',
                'required' => false,
            ])
            ->add('matchesPlayedBeforeDeadline', IntegerType::class, [
                'label' => 'Partidos jugados antes del plazo',
                'constraints' => [
                    new Assert\NotNull(message: 'Indica los partidos jugados antes del plazo.'),
                    new Assert\Range(min: 0, max: 100),
                ],
            ])
            ->add('isDisqualified', CheckboxType::class, [
                'label' => 'Descalificado',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Registration::class,
        ]);
    }
}
