<?php

namespace App\Form\Studio\Riddle;

use App\Entity\Choice;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;

/**
 * QCM : le joueur choisit une réponse parmi plusieurs propositions, dont une seule est correcte.
 */
class MultipleChoiceRiddleType extends RiddleType
{
    protected function addAnswerFields(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('choices', CollectionType::class, [
                'label' => 'Choix proposés',
                'entry_type' => ChoiceEntryType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'delete_empty' => fn (?Choice $choice) => null === $choice || '' === trim((string) $choice->getLabel()),
                // passe par addChoice / removeChoice pour rattacher et supprimer les propositions
                'by_reference' => false,
                'prototype' => true,
                'error_bubbling' => false,
            ])
            ->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event): void {
                $choices = $event->getForm()->get('choices');
                $count = \count($choices->getData() ?? []);
                $correct = array_filter([...$choices->getData() ?? []], fn (Choice $choice) => true === $choice->isCorrect());

                if ($count < 2) {
                    $choices->addError(new FormError('Un QCM doit proposer au moins deux choix.'));
                } elseif (1 !== \count($correct)) {
                    $choices->addError(new FormError('Coche exactement un choix correct.'));
                }
            });
    }
}
