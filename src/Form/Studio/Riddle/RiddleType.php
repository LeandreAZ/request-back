<?php

namespace App\Form\Studio\Riddle;

use App\Entity\Riddle;
use App\Enum\RiddleDifficulty;
use App\Form\DurationType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\NotNull;

/**
 * Champs communs à toutes les catégories d'énigme. Chaque catégorie a son propre formulaire
 * qui étend celui-ci et ajoute ses champs (réponse, code, coordonnées ou choix).
 */
class RiddleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var Riddle $riddle */
        $riddle = $builder->getData();

        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre de l\'énigme',
                'attr' => ['placeholder' => 'Le repas de midi', 'maxlength' => 50],
            ])
            ->add('riddleOrder', IntegerType::class, [
                'label' => 'Position dans la chasse',
                'attr' => ['min' => 1],
                // des joueurs ont commencé : réordonner changerait leur progression
                'disabled' => $options['structure_locked'],
                'help' => $options['structure_locked'] ? 'Des joueurs sont inscrits : l\'ordre des énigmes ne peut plus changer.' : null,
            ])
            ->add('locationText', TextareaType::class, [
                'label' => 'Énoncé',
                'required' => false,
                'help' => 'Le texte et/ou l\'image ci-dessous forment l\'énoncé : au moins l\'un des deux est obligatoire.',
                'attr' => ['rows' => 3, 'maxlength' => 255, 'placeholder' => 'Rendez-vous là où les étudiants mangent le midi et saisissez le nom du lieu.'],
            ])
            ->add('locationImage', FileType::class, [
                'label' => 'Image de l\'énoncé',
                'mapped' => false,
                'required' => false,
                'help' => null !== $riddle->getLocationImage()
                    ? 'Une image est déjà enregistrée. Choisis un fichier seulement pour la remplacer.'
                    : 'Facultative. JPG, PNG ou WebP, 4 Mo maximum.',
                'constraints' => [
                    new Image(
                        maxSize: '4M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        mimeTypesMessage: 'Format d\'image non supporté (JPG, PNG ou WebP).',
                    ),
                ],
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
            ]);

        if (null !== $riddle->getLocationImage()) {
            $builder->add('removeLocationImage', CheckboxType::class, [
                'label' => 'Supprimer l\'image actuelle',
                'mapped' => false,
                'required' => false,
            ]);
        }

        $this->addAnswerFields($builder, $options);

        $builder
            ->add('difficulty', EnumType::class, [
                'class' => RiddleDifficulty::class,
                'label' => 'Difficulté',
            ])
            ->add('malus', DurationType::class, [
                'label' => 'Malus en cas d\'erreur',
                'help' => $riddle->hasPenalty() ?
                    'Temps ajouté au chrono du joueur à chaque mauvaise réponse.'
                    : 'Pas de malus pour ce type d\'énigme : seul le temps compte.',
                'constraints' => [new NotNull(message: 'Le malus est obligatoire.')],
                'disabled' => !$riddle->hasPenalty(),
            ])
            ->addEventListener(FormEvents::POST_SUBMIT, self::checkStatement(...));
    }

    /**
     * champs propres à la catégorie, ajoutés par les formulaires enfants.
     *
     * @param array<string, mixed> $options
     */
    protected function addAnswerFields(FormBuilderInterface $builder, array $options): void
    {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Riddle::class,
            'structure_locked' => false,
        ]);
        $resolver->setAllowedTypes('structure_locked', 'bool');
    }

    /**
     * l'énoncé est le texte et/ou l'image : au moins l'un des deux.
     */
    private static function checkStatement(FormEvent $event): void
    {
        $form = $event->getForm();
        $riddle = $form->getData();
        if (!$riddle instanceof Riddle) {
            return;
        }

        $hasText = '' !== trim((string) $riddle->getLocationText());
        $keepsImage = null !== $riddle->getLocationImage()
            && !($form->has('removeLocationImage') && true === $form->get('removeLocationImage')->getData());
        $hasNewImage = null !== $form->get('locationImage')->getData();

        if (!$hasText && !$keepsImage && !$hasNewImage) {
            $form->get('locationText')->addError(new FormError('L\'énoncé est obligatoire : écris un texte ou ajoute une image.'));
        }
    }
}
