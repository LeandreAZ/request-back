<?php

namespace App\Form\Studio\Riddle;

use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Énigme validée par le scan d'un QR code affiché sur place.
 */
class QrCodeRiddleType extends RiddleType
{
    protected function addAnswerFields(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('solution', TextType::class, [
            'label' => 'Code attendu dans le QR',
            'help' => 'Le QR code est généré automatiquement à partir de ce texte. Enregistre l\'énigme puis télécharge le QR code pour l\'imprimer et le placer sur le lieu de l\'énigme.',
            'attr' => ['placeholder' => 'RQ-M-2026-03', 'maxlength' => 255],
            'constraints' => [new NotBlank(message: 'Le code attendu est obligatoire.')],
        ]);
    }
}
