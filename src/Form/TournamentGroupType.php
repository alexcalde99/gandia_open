<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Division;
use App\Entity\TournamentGroup;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class TournamentGroupType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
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
            ->add('name', TextType::class, [
                'label' => 'Nombre del grupo',
                'constraints' => [
                    new Assert\NotBlank(message: 'El nombre es obligatorio.'),
                    new Assert\Length(max: 60),
                ],
            ])
            ->add('code', TextType::class, [
                'label' => 'Código',
                'help' => 'Código corto usado en el cuadro (A, B…).',
                'constraints' => [
                    new Assert\NotBlank(message: 'El código es obligatorio.'),
                    new Assert\Length(max: 5),
                ],
            ])
            ->add('qualifiersCount', IntegerType::class, [
                'label' => 'Clasificados',
                'constraints' => [
                    new Assert\NotNull(message: 'Indica cuántos jugadores clasifican.'),
                    new Assert\Range(min: 0, max: 64),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => TournamentGroup::class,
        ]);
    }
}
