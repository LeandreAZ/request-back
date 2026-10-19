<?php

namespace App\Form;

use App\Entity\Riddle;
use App\Enum\RiddleDifficulty;
use App\Enum\RiddleType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

class CreateRiddleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => "Titre de l'énigme",
                'constraints' => [
                    new NotBlank(message: 'Le titre est obligatoire'),
                ],
                'attr' => [
                    'class' => 'request-input',
                    'placeholder' => 'Ex : Le mystère de l\'amphithéâtre',
                ],
            ])
            ->add('type', EnumType::class, [
                'class' => RiddleType::class,
                'choice_label' => fn (RiddleType $choice) => ucfirst($choice->value),
                'label' => 'Type d\'énigme',
                'attr' => ['class' => 'request-select'],
            ])
            ->add('difficulty', EnumType::class, [
                'class' => RiddleDifficulty::class,
                'choice_label' => fn (RiddleDifficulty $choice) => ucfirst($choice->value),
                'label' => 'Difficulté',
                'attr' => ['class' => 'request-select'],
            ])
            ->add('malus', IntegerType::class, [
                'label' => 'Pénalité en secondes (malus)',
                'data' => 0,
                'constraints' => [
                    new NotBlank(),
                    new PositiveOrZero(message: 'Le malus doit être positif ou nul'),
                ],
                'attr' => [
                    'class' => 'request-input',
                    'placeholder' => '60',
                    'min' => 0,
                ],
            ])
            ->add('locationText', TextareaType::class, [
                'label' => 'Indice textuel / Consigne',
                'required' => false,
                'attr' => [
                    'class' => 'request-textarea',
                    'rows' => 3,
                    'placeholder' => 'Cherche près de la statue du hall d\'entrée...',
                ],
            ])
            ->add('locationImage', FileType::class, [
                'label' => 'Image d\'indice',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File(maxSize: '4M', mimeTypes: ['image/jpeg', 'image/png', 'image/webp'], mimeTypesMessage: 'Format d\'image non supporté (JPG, PNG ou WEBP)'),
                ],
                'attr' => [
                    'class' => 'request-input request-file',
                    'accept' => 'image/jpeg,image/png,image/webp',
                ],
            ])
            ->add('solution', TextType::class, [
                'label' => 'Solution ou mot-clé attendu',
                'required' => false,
                'attr' => [
                    'class' => 'request-input',
                    'placeholder' => 'Ex : 404',
                ],
            ])
            ->add('latitude', NumberType::class, [
                'label' => 'Latitude',
                'required' => false,
                'scale' => 6,
                'attr' => [
                    'class' => 'request-input',
                    'placeholder' => '49.258329',
                ],
            ])
            ->add('longitude', NumberType::class, [
                'label' => 'Longitude',
                'required' => false,
                'scale' => 6,
                'attr' => [
                    'class' => 'request-input',
                    'placeholder' => '4.031696',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Riddle::class,
        ]);
    }
}
