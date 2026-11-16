<?php

namespace App\Form\Studio\Riddle;

use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Énigme à réponse libre : la réponse du joueur est comparée sans tenir compte des majuscules ni des accents.
 */
class TextRiddleType extends RiddleType
{
    protected function addAnswerFields(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('solution', TextType::class, [
            'label' => 'Réponse attendue',
            'help' => 'Les majuscules, les accents et les espaces en trop ne comptent pas.',
            'attr' => ['placeholder' => 'cafeteria', 'maxlength' => 255],
            'constraints' => [new NotBlank(message: 'La réponse attendue est obligatoire.')],
        ]);
    }
}
