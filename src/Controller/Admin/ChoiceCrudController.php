<?php

namespace App\Controller\Admin;

use App\Entity\Choice;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;

/**
 * @extends AbstractCrudController<Choice>
 */
class ChoiceCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Choice::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Choix')
            ->setEntityLabelInPlural('Choix');
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(EntityFilter::new('riddleId.hunt', 'Chasse'))
            ->add(EntityFilter::new('riddleId', 'Énigme'));
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('riddleId.hunt', 'Chasse')->hideOnForm();
        yield AssociationField::new('riddleId', 'Énigme')->setRequired(true);
        yield TextField::new('label', 'Libellé');
        yield BooleanField::new('isCorrect', 'Bonne réponse');
    }
}
