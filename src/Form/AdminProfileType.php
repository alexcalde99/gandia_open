<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Perfil del administrador autenticado: nombre, email y contraseña opcional.
 */
final class AdminProfileType extends AbstractType
{
    private const MIN_PASSWORD_LENGTH = 8;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nombre',
                'constraints' => [
                    new Assert\NotBlank(message: 'El nombre es obligatorio.'),
                    new Assert\Length(max: 120),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Correo electrónico',
                'help' => 'Si lo cambias tendrás que volver a iniciar sesión.',
                'constraints' => [
                    new Assert\NotBlank(message: 'El correo electrónico es obligatorio.'),
                    new Assert\Email(message: 'Introduce un correo electrónico válido.'),
                    new Assert\Length(max: 180),
                ],
            ])
            ->add('plainPassword', RepeatedType::class, [
                'label' => 'Contraseña',
                'type' => PasswordType::class,
                'mapped' => false,
                'required' => false,
                'first_options' => [
                    'label' => 'Nueva contraseña',
                    'help' => 'Déjala en blanco si no quieres cambiarla.',
                ],
                'second_options' => ['label' => 'Repite la contraseña'],
                'invalid_message' => 'Las dos contraseñas deben coincidir.',
                'constraints' => [
                    new Assert\Callback(callback: $this->validatePlainPassword(...)),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }

    /**
     * La contraseña es opcional: solo se valida la longitud cuando se ha escrito algo.
     */
    private function validatePlainPassword(mixed $plainPassword, ExecutionContextInterface $context): void
    {
        if (!\is_string($plainPassword) || '' === $plainPassword) {
            return;
        }

        if (mb_strlen($plainPassword) < self::MIN_PASSWORD_LENGTH) {
            $context->buildViolation(sprintf('La contraseña debe tener al menos %d caracteres.', self::MIN_PASSWORD_LENGTH))
                ->addViolation();
        }
    }
}
