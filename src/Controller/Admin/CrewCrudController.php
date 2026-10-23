<?php

namespace App\Controller\Admin;

use App\Entity\Crew;
use App\Entity\User;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * équipes de joueurs, en lecture seule : elles sont gérées par les joueurs depuis le front.
 *
 * @extends AbstractCrudController<Crew>
 */
class CrewCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Crew::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Équipe de joueurs')
            ->setEntityLabelInPlural('Équipes de joueurs')
            ->setSearchFields(['label'])
            ->setDefaultSort(['label' => 'ASC'])
            ->setDefaultRowAction(Action::DETAIL);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->disable(Action::NEW, Action::EDIT, Action::DELETE, Action::BATCH_DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id');
        yield TextField::new('label', 'Nom');
        yield Field::new('hunt', 'Chasse')
            ->formatValue(fn ($value, Crew $crew) => (string) ($crew->getHunt() ?? '-'));
        yield AssociationField::new('founder', 'Fondateur');
        yield Field::new('members', 'Membres')
            ->setTemplatePath('admin/field/members.html.twig')
            ->formatValue(fn ($value, Crew $crew) => implode(', ', array_map(
                fn (User $user) => (string) $user,
                $crew->getMembers(),
            )) ?: 'Aucun membre');
    }
}
