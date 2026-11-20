<?php

namespace App\Controller\Admin;

use App\Entity\Riddle;
use App\Enum\RiddleType;
use App\Repository\RiddleRepository;
use App\Service\QrCodeManager;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;

/**
 * @extends AbstractCrudController<Riddle>
 */
class RiddleCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly RiddleRepository $riddleRepository,
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly QrCodeManager $qrCodeManager,
    ) {
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->qrCodeManager->sync($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->qrCodeManager->sync($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    public function deleteEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        parent::deleteEntity($entityManager, $entityInstance);
        $this->qrCodeManager->remove($entityInstance);
    }

    public function createNewFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        return parent::createNewFormBuilder($entityDto, $formOptions, $context)
            ->addEventListener(FormEvents::SUBMIT, function (FormEvent $event): void {
                $riddle = $event->getData();
                if ($riddle instanceof Riddle && null !== $riddle->getHunt()) {
                    $riddle->setRiddleOrder($this->riddleRepository->nextOrder($riddle->getHunt()));
                }
            });
    }

    public static function getEntityFqcn(): string
    {
        return Riddle::class;
    }

    public function configureAssets(Assets $assets): Assets
    {
        return $assets->addAssetMapperEntry('admin-riddle');
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Énigme')
            ->setEntityLabelInPlural('Énigmes')
            ->setDefaultRowAction(Action::DETAIL)
            ->setDefaultSort(['hunt' => 'ASC', 'riddleOrder' => 'ASC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $this->choicesAction())
            ->add(Crud::PAGE_DETAIL, $this->choicesAction());
    }

    private function choicesAction(): Action
    {
        return Action::new('choices', 'Choix', 'fa fa-list')
            ->displayIf(fn (Riddle $riddle): bool => RiddleType::MULTIPLE_CHOICE === $riddle->getType())
            ->linkToUrl(fn (Riddle $riddle): string => $this->adminUrlGenerator
                ->unsetAll()
                ->setController(ChoiceCrudController::class)
                ->setAction(Action::INDEX)
                ->set('filters', ['riddleId' => ['comparison' => '=', 'value' => $riddle->getId()]])
                ->generateUrl());
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('hunt')->add('type');
    }

    public function configureFields(string $pageName): iterable
    {
        $cases = RiddleType::cases();
        $noPenalty = array_filter($cases, fn (RiddleType $type) => !$type->hasPenalty());
        $noPenaltyValues = array_values(array_map(fn (RiddleType $type) => $type->value, $noPenalty));

        yield AssociationField::new('hunt', 'Chasse')
            ->setRequired(true)
            ->setFormTypeOption('disabled', Crud::PAGE_EDIT === $pageName);
        yield IntegerField::new('riddleOrder', 'Ordre')->hideOnForm();
        yield TextField::new('title', 'Titre');
        yield ChoiceField::new('type')->renderAsBadges();
        yield ChoiceField::new('difficulty', 'Difficulté')->hideOnIndex();
        yield IntegerField::new('malus', 'Malus (s)')
            ->setHtmlAttribute('data-no-penalty-types', json_encode($noPenaltyValues));
        yield TextField::new('solution')->hideOnIndex();
        yield TextField::new('locationText', 'Indice de lieu')->hideOnIndex();
        yield TextField::new('locationImage', 'Image du lieu')->hideOnIndex();
        yield NumberField::new('latitude')->setNumDecimals(6)->hideOnIndex();
        yield NumberField::new('longitude')->setNumDecimals(6)->hideOnIndex();
    }
}
