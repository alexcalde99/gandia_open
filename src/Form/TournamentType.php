<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Tournament;
use App\Tournament\ScoringRule;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class TournamentType extends AbstractType
{
    private const PRIZE_POSITIONS = [1, 2, 3, 4];

    private const SCORING_FIELDS = [
        'straightSetsWin' => 'Regla: victoria en dos sets',
        'straightSetsLoss' => 'Regla: derrota en dos sets',
        'superTieBreakWin' => 'Regla: victoria en súper tie-break',
        'superTieBreakLoss' => 'Regla: derrota en súper tie-break',
    ];

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nombre del torneo',
                'constraints' => [
                    new Assert\NotBlank(message: 'El nombre es obligatorio.'),
                    new Assert\Length(max: 120),
                ],
            ])
            ->add('entryFeeAmount', IntegerType::class, [
                'label' => 'Inscripción (céntimos)',
                'help' => '1000 = 10,00 €',
                'constraints' => [
                    new Assert\NotNull(message: 'La cuota de inscripción es obligatoria.'),
                    new Assert\Range(min: 0, max: 100000000),
                ],
            ])
            ->add('groupStageStart', DateType::class, $this->dateOptions('Liguilla: inicio'))
            ->add('groupStageEnd', DateType::class, $this->dateOptions('Liguilla: fin'))
            ->add('knockoutStart', DateType::class, $this->dateOptions('Eliminatorias: inicio'))
            ->add('knockoutEnd', DateType::class, $this->dateOptions('Eliminatorias: fin'))
            ->add('minMatchesDeadline', DateType::class, $this->dateOptions('Plazo mínimo de partidos'))
            ->add('minMatchesRequired', IntegerType::class, [
                'label' => 'Partidos mínimos antes del plazo',
                'constraints' => [
                    new Assert\NotNull(message: 'Indica el mínimo de partidos.'),
                    new Assert\Range(min: 0, max: 100),
                ],
            ])
            ->add('scoringEffectiveFrom', DateType::class, [
                'label' => 'Regla de puntuación vigente desde',
                'help' => 'Opcional. Vacío = la regla se aplica a todo el torneo.',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'required' => false,
            ]);

        foreach (self::PRIZE_POSITIONS as $position) {
            $builder->add('prize' . $position, IntegerType::class, [
                'label' => sprintf('%dº clasificado (%%)', $position),
                'mapped' => false,
                'constraints' => [new Assert\Range(min: 0, max: 100)],
            ]);
        }

        foreach (self::SCORING_FIELDS as $field => $label) {
            $builder->add($field, IntegerType::class, [
                'label' => $label,
                'mapped' => false,
                'required' => false,
                'constraints' => [new Assert\Range(min: 0, max: 100)],
            ]);
        }

        $builder->addEventListener(FormEvents::PRE_SET_DATA, static function (FormEvent $event): void {
            $tournament = $event->getData();

            if (!$tournament instanceof Tournament) {
                return;
            }

            $form = $event->getForm();
            $percentages = $tournament->getPrizePercentages();

            foreach (self::PRIZE_POSITIONS as $position) {
                $form->get('prize' . $position)->setData($percentages[$position] ?? null);
            }

            $rule = $tournament->getScoringRule();

            foreach (array_keys(self::SCORING_FIELDS) as $field) {
                $value = is_array($rule) && isset($rule[$field]) ? (int) $rule[$field] : null;
                $form->get($field)->setData($value);
            }
        });

        $builder->addEventListener(FormEvents::POST_SUBMIT, static function (FormEvent $event): void {
            $tournament = $event->getData();

            if (!$tournament instanceof Tournament) {
                return;
            }

            $form = $event->getForm();
            $percentages = [];
            $total = 0;

            foreach (self::PRIZE_POSITIONS as $position) {
                $value = $form->get('prize' . $position)->getData();
                $percentages[$position] = is_int($value) ? $value : 0;
                $total += $percentages[$position];
            }

            if (100 !== $total) {
                $form->get('prize1')->addError(new FormError(
                    'Los porcentajes de premio deben sumar 100 % (suman ' . $total . ' %).'
                ));
            } else {
                try {
                    $tournament->setPrizePercentages($percentages);
                } catch (\DomainException $e) {
                    $form->get('prize1')->addError(new FormError($e->getMessage()));
                }
            }

            $rule = [];
            $hasAny = false;

            foreach (array_keys(self::SCORING_FIELDS) as $field) {
                $value = $form->get($field)->getData();

                if (null === $value) {
                    continue;
                }

                $hasAny = true;
                $rule[$field] = (int) $value;
            }

            try {
                if (!$hasAny) {
                    $tournament->setScoringRule(null);
                    $tournament->setScoringEffectiveFrom(null);

                    return;
                }

                if (count(self::SCORING_FIELDS) !== count($rule)) {
                    $form->get('straightSetsWin')->addError(new FormError(
                        'Define las cuatro puntuaciones de la regla o deja todas vacías.'
                    ));

                    return;
                }

                $tournament->setScoringRule(ScoringRule::fromArray($rule)->toArray());
            } catch (\DomainException $e) {
                $form->get('straightSetsWin')->addError(new FormError($e->getMessage()));
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Tournament::class,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function dateOptions(string $label): array
    {
        return [
            'label' => $label,
            'widget' => 'single_text',
            'input' => 'datetime_immutable',
            'empty_data' => static fn (): \DateTimeImmutable => new \DateTimeImmutable('today'),
            'constraints' => [new Assert\NotNull(message: 'La fecha es obligatoria.')],
        ];
    }
}
