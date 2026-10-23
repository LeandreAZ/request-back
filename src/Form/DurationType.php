<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

/**
 * Saisie d'une durée en heures, minutes et secondes, stockée en secondes.
 */
class DurationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $part = fn (string $label, ?int $max) => [
            'label' => $label,
            'required' => false,
            'empty_data' => '0',
            'constraints' => [new PositiveOrZero()],
            'attr' => array_filter(['min' => 0, 'max' => $max], fn ($value) => null !== $value),
        ];

        $builder
            ->add('hours', IntegerType::class, $part('Heures', null))
            ->add('minutes', IntegerType::class, $part('Minutes', 59))
            ->add('seconds', IntegerType::class, $part('Secondes', 59))
            ->addModelTransformer(new CallbackTransformer(
                fn (?int $total) => null === $total ? ['hours' => null, 'minutes' => null, 'seconds' => null] : [
                    'hours' => intdiv($total, 3600),
                    'minutes' => intdiv($total % 3600, 60),
                    'seconds' => $total % 60,
                ],
                fn (?array $parts) => null === $parts ? null
                    : (int) ($parts['hours'] ?? 0) * 3600 + (int) ($parts['minutes'] ?? 0) * 60 + (int) ($parts['seconds'] ?? 0),
            ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'compound' => true,
            'error_bubbling' => false,
        ]);
    }
}
