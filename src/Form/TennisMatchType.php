<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Division;
use App\Entity\Player;
use App\Entity\TennisMatch;
use App\Entity\Tournament;
use App\Entity\TournamentGroup;
use App\Enum\MatchPhase;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class TennisMatchType extends AbstractType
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
            ->add('division', EntityType::class, [
                'label' => 'División',
                'class' => Division::class,
                'placeholder' => 'Selecciona una división',
                'choice_label' => static fn (Division $division): string => sprintf(
                    '%s · %s',
                    $division->getTournament()?->getName() ?? 'Sin torneo',
                    $division->getName()
                ),
                'constraints' => [new Assert\NotNull(message: 'Selecciona una división.')],
            ])
            ->add('group', EntityType::class, [
                'label' => 'Grupo',
                'class' => TournamentGroup::class,
                'required' => false,
                'placeholder' => 'Sin grupo (eliminatoria)',
                'choice_label' => static fn (TournamentGroup $group): string => sprintf(
                    '%s · %s',
                    $group->getDivision()?->getName() ?? 'Sin división',
                    $group->getName()
                ),
            ])
            ->add('phase', EnumType::class, [
                'label' => 'Fase',
                'class' => MatchPhase::class,
                'choice_label' => static fn (MatchPhase $phase): string => $phase->label(),
                'choice_label' => static fn (MatchPhase $phase): string => $phase->label(),
                'constraints' => [new Assert\NotNull(message: 'Selecciona una fase.')],
            ])
            ->add('roundLabel', TextType::class, [
                'label' => 'Etiqueta de ronda',
                'help' => 'Opcional (p. ej. «Octavos · A1 vs B8»).',
                'required' => false,
                'constraints' => [new Assert\Length(max: 60)],
            ])
            ->add('player1', EntityType::class, [
                'label' => 'Jugador 1',
                'class' => Player::class,
                'choice_label' => 'name',
                'required' => false,
                'placeholder' => 'Por definir',
            ])
            ->add('player2', EntityType::class, [
                'label' => 'Jugador 2',
                'class' => Player::class,
                'choice_label' => 'name',
                'required' => false,
                'placeholder' => 'Por definir',
            ])
            ->add('scheduledFrom', DateType::class, [
                'label' => 'Programado desde',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'required' => false,
            ])
            ->add('scheduledTo', DateType::class, [
                'label' => 'Programado hasta',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'required' => false,
            ])
            ->add('notes', TextareaType::class, [
                'label' => 'Notas',
                'required' => false,
                'attr' => ['rows' => 3],
                'constraints' => [new Assert\Length(max: 500)],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => TennisMatch::class,
        ]);
    }
}
