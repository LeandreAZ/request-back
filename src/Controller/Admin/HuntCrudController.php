<?php

namespace App\Controller\Admin;

use App\Entity\Hunt;
use App\Form\DurationType;
use App\Service\QrCodeManager;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * @extends AbstractCrudController<Hunt>
 */
class HuntCrudController extends AbstractCrudController
{
    /** code d'accès saisi dans le formulaire (null : garder le code actuel) */
    private ?string $submittedAccessCode = null;

    private bool $removeAccessCode = false;

    public function __construct(
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly QrCodeManager $qrCodeManager,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Hunt::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Chasse')
            ->setEntityLabelInPlural('Chasses')
            ->setDefaultSort(['dateStart' => 'DESC'])
            ->setDefaultRowAction(Action::DETAIL);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $this->riddlesAction())
            ->add(Crud::PAGE_DETAIL, $this->riddlesAction());
    }

    private function riddlesAction(): Action
    {
        return Action::new('riddles', 'Énigmes', 'fa fa-puzzle-piece')
            ->linkToUrl(fn (Hunt $hunt): string => $this->adminUrlGenerator
                ->unsetAll()
                ->setController(RiddleCrudController::class)
                ->setAction(Action::INDEX)
                ->set('filters', ['hunt' => ['comparison' => '=', 'value' => $hunt->getId()]])
                ->generateUrl());
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('team')->add('available')->add('difficulty')->add('isIndividual');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('label', 'Nom');
        yield AssociationField::new('team', 'Équipe')->setRequired(true);
        yield ChoiceField::new('difficulty', 'Difficulté');
        yield DateTimeField::new('dateStart', 'Début');
        yield DateTimeField::new('dateEnd', 'Fin');
        yield BooleanField::new('available', 'Disponible');
        yield BooleanField::new('isIndividual', 'Individuelle')
            ->renderAsSwitch(false)
            ->setHelp('Cochée : chaque joueur joue seul. Décochée : les joueurs jouent en équipes.');
        yield IntegerField::new('nbMaxParticipants', 'Joueurs max par équipe')
            ->setHelp('Utilisé seulement pour les chasses en équipe.');
        // seul le statut est affiché, jamais le code
        yield BooleanField::new('private', 'Privée')->hideOnForm()->renderAsSwitch(false);
        yield Field::new('duration', 'Durée estimée')
            ->hideOnIndex()
            ->setFormType(DurationType::class)
            ->setTemplatePath('admin/field/duration.html.twig');
        yield TextareaField::new('description')->hideOnIndex();
        yield TextField::new('image')->hideOnIndex();

        $editing = Crud::PAGE_EDIT === $pageName;
        yield Field::new('accessCode', 'Code d\'accès')
            ->onlyOnForms()
            ->setFormType(PasswordType::class)
            ->setFormTypeOptions(['mapped' => false, 'required' => false])
            ->setHelp($editing
                ? 'Laisser vide pour garder le code actuel.'
                : 'Laisser vide pour une chasse publique.');

        $hunt = $this->getContext()?->getEntity()->getInstance();
        if ($editing && $hunt instanceof Hunt && $hunt->isPrivate()) {
            yield Field::new('removeAccessCode', 'Rendre la chasse publique')
                ->onlyOnForms()
                ->setFormType(CheckboxType::class)
                ->setFormTypeOptions(['mapped' => false, 'required' => false])
                ->setHelp('Supprime le code d\'accès actuel.');
        }
    }

    public function createNewFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        return $this->captureAccessCode(parent::createNewFormBuilder($entityDto, $formOptions, $context));
    }

    public function createEditFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        return $this->captureAccessCode(parent::createEditFormBuilder($entityDto, $formOptions, $context));
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->applyAccessCode($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->applyAccessCode($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    public function deleteEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $riddles = $entityInstance->getRiddles()->toArray();
        parent::deleteEntity($entityManager, $entityInstance);
        foreach ($riddles as $riddle) {
            $this->qrCodeManager->remove($riddle);
        }
    }

    private function captureAccessCode(FormBuilderInterface $builder): FormBuilderInterface
    {
        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event): void {
            $form = $event->getForm();
            $code = $form->get('accessCode')->getData();
            $this->submittedAccessCode = \is_string($code) && '' !== trim($code) ? trim($code) : null;
            $this->removeAccessCode = $form->has('removeAccessCode') && true === $form->get('removeAccessCode')->getData();
        });

        return $builder;
    }

    private function applyAccessCode(Hunt $hunt): void
    {
        if (null !== $this->submittedAccessCode) {
            $hunt->setPassword($this->passwordHasher->hashPassword($hunt, $this->submittedAccessCode));
        } elseif ($this->removeAccessCode) {
            $hunt->setPassword(null);
        }
    }
}
