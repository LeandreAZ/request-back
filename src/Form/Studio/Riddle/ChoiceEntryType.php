<?php

namespace App\Form\Studio\Riddle;

use App\Entity\Choice;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Une proposition de réponse d'un QCM.
 */
class ChoiceEntryType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('label', TextType::class, [
                'label' => 'Proposition',
                'attr' => ['maxlength' => 50, 'placeholder' => 'Proposition'],
            ])
            ->add('isCorrect', CheckboxType::class, [
                'label' => 'Correct',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Choice::class,
            'empty_data' => fn () => new Choice()->setIsCorrect(false),
        ]);
    }
}
