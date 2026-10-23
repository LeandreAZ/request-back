<?php

namespace App\Controller\Admin;

use App\Entity\Team;
use App\Entity\User;
use App\Service\UserDeletion;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * @extends AbstractCrudController<User>
 */
class UserCrudController extends AbstractCrudController
{
    public const ROLES = [
        'Joueur' => 'ROLE_USER',
        'Designer' => 'ROLE_DESIGNER',
        'Administrateur' => 'ROLE_ADMIN',
    ];

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly UserDeletion $userDeletion,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Utilisateur')
            ->setEntityLabelInPlural('Utilisateurs')
            ->setSearchFields(['email', 'firstName', 'lastName'])
            ->setDefaultSort(['lastName' => 'Demo', 'firstName' => 'Demo']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            // un administrateur ne peut pas supprimer son propre compte
            ->update(Crud::PAGE_INDEX, Action::DELETE, fn (Action $action) => $action->displayIf(fn (User $user) => $user !== $this->getUser()))
            ->update(Crud::PAGE_DETAIL, Action::DELETE, fn (Action $action) => $action->displayIf(fn (User $user) => $user !== $this->getUser()));
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield EmailField::new('email', 'Email');
        yield TextField::new('firstName', 'Prénom');
        yield TextField::new('lastName', 'Nom');
        yield ChoiceField::new('roles', 'Rôles')
            ->setChoices(self::ROLES)
            ->allowMultipleChoices()
            ->renderExpanded()
            ->renderAsBadges([
                'ROLE_USER' => 'secondary',
                'ROLE_DESIGNER' => 'info',
                'ROLE_ADMIN' => 'danger',
            ])
            ->setHelp('Tout utilisateur garde le rôle Joueur.');

        $creating = Crud::PAGE_NEW === $pageName;
        yield TextField::new('plainPassword', $creating ? 'Mot de passe' : 'Nouveau mot de passe')
            ->onlyOnForms()
            ->setFormType(RepeatedType::class)
            ->setFormTypeOptions([
                'type' => PasswordType::class,
                'first_options' => ['label' => $creating ? 'Mot de passe' : 'Nouveau mot de passe'],
                'second_options' => ['label' => 'Confirmation'],
                'invalid_message' => 'Les deux mots de passe ne correspondent pas.',
                'constraints' => $creating ? [new NotBlank(message: 'Le mot de passe est obligatoire.')] : [],
            ])
            ->setRequired($creating)
            ->setHelp(($creating ? '' : 'Laisser vide pour conserver le mot de passe actuel. ').'12 caractères minimum, dont une majuscule et un caractère spécial.');

        yield DateTimeField::new('createdAt', 'Inscrit le')->hideOnForm();
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->hashPassword($entityInstance);
        $entityInstance->setCreatedAt(new \DateTimeImmutable());

        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->hashPassword($entityInstance);

        parent::updateEntity($entityManager, $entityInstance);
    }

    public function deleteEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if ($entityInstance === $this->getUser()) {
            $this->addFlash('danger', 'vous ne pouvez pas supprimer votre propre compte');

            return;
        }

        $blockingTeams = $this->userDeletion->blockingTeams($entityInstance);
        if ([] !== $blockingTeams) {
            $this->addFlash('danger', sprintf(
                'Suppression impossible : cet utilisateur est le seul membre de l\'équipe %s, qui a encore des chasses. Ajoutez un membre ou supprimez ses chasses d\'abord.',
                implode(', ', array_map(fn (Team $team) => '« '.$team->getLabel().' »', $blockingTeams)),
            ));

            return;
        }

        // transmet le rôle de fondateur, supprime les équipes devenues vides et recalcule les scores d'équipe
        $this->userDeletion->delete($entityInstance);
    }

    private function hashPassword(User $user): void
    {
        $plainPassword = $user->getPlainPassword();
        if (null === $plainPassword || '' === $plainPassword) {
            return;
        }

        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
        $user->setPlainPassword(null);
    }
}
