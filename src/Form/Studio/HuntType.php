<?php

namespace App\Form\Studio;

use App\Entity\Hunt;
use App\Enum\HuntDifficulty;
use App\Form\DurationType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;

/**
 * Création et modification d'une chasse depuis le Studio. L'équipe organisatrice n'est pas un champ :
 * c'est l'équipe active, fixée par le serveur.
 */
class HuntType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var Hunt $hunt */
        $hunt = $builder->getData();
        $editing = null !== $hunt->getId();
        // des joueurs ont commencé : on ne change plus le mode de jeu sous leurs pieds
        $hasPlayers = !$hunt->getParticipations()->isEmpty() || !$hunt->getCompetes()->isEmpty();

        $builder
            ->add('label', TextType::class, [
                'label' => 'Nom de la chasse',
                'attr' => ['placeholder' => 'Chasse du bâtiment M', 'maxlength' => 50],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => ['rows' => 3, 'placeholder' => 'Parcours en quatre étapes dans le bâtiment M', 'maxlength' => 255],
            ])
            ->add('difficulty', EnumType::class, [
                'class' => HuntDifficulty::class,
                'label' => 'Difficulté',
            ])
            ->add('duration', DurationType::class, [
                'label' => 'Durée estimée',
            ])
            ->add('isIndividual', ChoiceType::class, [
                'label' => 'Mode de jeu',
                'expanded' => true,
                'choices' => ['Solo' => true, 'Équipe' => false],
                'choice_attr' => fn (bool $individual) => ['data-help' => $individual
                    ? 'Chaque joueur fait la chasse seul.'
                    : 'Les joueurs créent ou rejoignent une équipe avec un code.'],
                'disabled' => $hasPlayers,
                'help' => $hasPlayers ? 'Des joueurs sont inscrits : le mode de jeu ne peut plus changer.' : null,
            ])
            ->add('nbMaxParticipants', IntegerType::class, [
                'label' => 'Nombre maximal de participants',
                'help' => 'En solo : nombre maximal de joueurs inscrits. En équipe : nombre maximal de membres par équipe.',
                'attr' => ['min' => 1],
            ])
            ->add('dateStart', DateTimeType::class, [
                'label' => 'Date de début',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('dateEnd', DateTimeType::class, [
                'label' => 'Date de fin',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('image', FileType::class, [
                'label' => 'Image de la chasse',
                'mapped' => false,
                'required' => false,
                'help' => 'Facultative. JPG, PNG ou WebP, 2 Mo maximum.',
                'constraints' => [
                    new Image(
                        maxSize: '2M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        mimeTypesMessage: 'Merci de choisir une image JPG, PNG ou WebP.',
                    ),
                ],
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
            ])
            ->add('accessCode', PasswordType::class, [
                'label' => 'Code d\'accès',
                'mapped' => false,
                'required' => false,
                'help' => $editing && $hunt->isPrivate()
                    ? 'La chasse est privée. Laisse vide pour garder le code actuel.'
                    : 'Facultatif. Avec un code, seuls les joueurs qui le connaissent peuvent s\'inscrire.',
                'attr' => ['autocomplete' => 'new-password'],
            ])
            ->add('available', CheckboxType::class, [
                'label' => $editing ? 'Chasse publiée (visible par les participants)' : 'Publier immédiatement la chasse (visible par les participants)',
                'required' => false,
            ]);

        if ($editing && $hunt->isPrivate()) {
            $builder->add('removeAccessCode', CheckboxType::class, [
                'label' => 'Rendre la chasse publique (supprimer le code d\'accès)',
                'mapped' => false,
                'required' => false,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Hunt::class,
        ]);
    }
}
