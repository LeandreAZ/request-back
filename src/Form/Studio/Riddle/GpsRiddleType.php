<?php

namespace App\Form\Studio\Riddle;

use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;

/**
 * Énigme validée par la position du joueur : il doit se trouver à moins de 30 mètres du point.
 */
class GpsRiddleType extends RiddleType
{
    protected function addAnswerFields(FormBuilderInterface $builder, array $options): void
    {
        $coordinate = fn (string $label, int $limit, string $placeholder) => [
            'label' => $label,
            'scale' => 6,
            'input' => 'string',
            'html5' => true,
            'attr' => ['step' => '0.000001', 'placeholder' => $placeholder],
            'constraints' => [
                new NotBlank(message: \sprintf('La %s est obligatoire.', mb_strtolower($label))),
                new Range(min: -$limit, max: $limit, notInRangeMessage: \sprintf('La %s doit être comprise entre {{ min }} et {{ max }}.', mb_strtolower($label))),
            ],
        ];

        $builder
            ->add('latitude', NumberType::class, $coordinate('Latitude', 90, '49.258300'))
            ->add('longitude', NumberType::class, $coordinate('Longitude', 180, '4.031100'));
    }
}
