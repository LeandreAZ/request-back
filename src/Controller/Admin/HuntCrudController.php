<?php

namespace App\Controller\Admin;

use App\Entity\Hunt;
use App\Enum\HuntDifficulty;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;

/**
 * @extends AbstractCrudController<Hunt>
 */
class HuntCrudController extends AbstractCrudController
{
    private const array DIFFICULTIES = [
        'Facile' => HuntDifficulty::EASY,
        'Moyenne' => HuntDifficulty::MEDIUM,
        'Difficile' => HuntDifficulty::HARD,
    ];

    public function __construct(
        private readonly AdminUrlGenerator $adminUrlGenerator,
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
        return $filters->add('team')->add('available')->add('difficulty');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('label', 'Nom');
        yield AssociationField::new('team', 'Équipe')->setRequired(true);
        yield ChoiceField::new('difficulty', 'Difficulté')
            ->setChoices(self::DIFFICULTIES)
            ->formatValue(fn (?HuntDifficulty $difficulty): string => (string) array_search($difficulty, self::DIFFICULTIES, true));
        yield DateTimeField::new('dateStart', 'Début');
        yield DateTimeField::new('dateEnd', 'Fin');
        yield BooleanField::new('available', 'Disponible');
        yield IntegerField::new('duration', 'Durée (min)')->hideOnIndex();
        yield TextareaField::new('description')->hideOnIndex();
        yield TextField::new('image')->hideOnIndex();
    }
}
