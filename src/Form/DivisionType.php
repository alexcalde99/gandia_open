<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Division;
use App\Entity\Tournament;
use App\Enum\TournamentFormat;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class DivisionType extends AbstractType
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
            ->add('name', TextType::class, [
                'label' => 'Nombre de la división',
                'constraints' => [
                    new Assert\NotBlank(message: 'El nombre es obligatorio.'),
                    new Assert\Length(max: 80),
                ],
            ])
            ->add('format', EnumType::class, [
                'label' => 'Formato',
                'class' => TournamentFormat::class,
                'choice_label' => static fn (TournamentFormat $format): string => $format->label(),
                'constraints' => [new Assert\NotNull(message: 'Selecciona un formato.')],
            ])
            ->add('qualifiersPerGroup', IntegerType::class, [
                'label' => 'Clasificados por grupo',
                'constraints' => [
                    new Assert\NotNull(message: 'Indica los clasificados por grupo.'),
                    new Assert\Range(min: 0, max: 64),
                ],
            ])
            ->add('bracketSize', IntegerType::class, [
                'label' => 'Tamaño del cuadro',
                'constraints' => [
                    new Assert\NotNull(message: 'Indica el tamaño del cuadro.'),
                    new Assert\Range(min: 2, max: 128),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Division::class,
        ]);
    }
}
