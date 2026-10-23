<?php

namespace App\Controller\Admin;

use App\Entity\Belong;
use App\Entity\Team;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Validator\StrongPassword;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * @extends AbstractCrudController<Team>
 */
class TeamCrudController extends AbstractCrudController
{
    /** @var list<User>|null designers choisis dans le formulaire */
    private ?array $submittedMembers = null;

    /** mot de passe saisi dans le formulaire (null : garder le mot de passe actuel) */
    private ?string $submittedPassword = null;

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Team::class;
    }

    /**
     * par défaut, l'administrateur connecté est le fondateur de l'équipe créée.
     */
    public function createEntity(string $entityFqcn): Team
    {
        $team = new Team();
        $user = $this->getUser();
        if ($user instanceof User) {
            $team->setFounder($user);
        }

        return $team;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Équipe')
            ->setEntityLabelInPlural('Équipes')
            ->setSearchFields(['label'])
            ->setDefaultSort(['label' => 'ASC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $canDelete = fn (Action $action) => $action->displayIf(fn (Team $team) => $team->getHunts()->isEmpty());

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->update(Crud::PAGE_INDEX, Action::DELETE, $canDelete)
            ->update(Crud::PAGE_DETAIL, Action::DELETE, $canDelete);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield TextField::new('label', 'Nom');
        yield AssociationField::new('founder', 'Fondateur')->setRequired(true);

        yield Field::new('members', 'Membres')
            ->hideOnForm()
            ->setTemplatePath('admin/field/members.html.twig')
            ->formatValue(fn ($value, Team $team) => implode(', ', array_map(
                fn (User $user) => self::userLabel($user),
                $team->getMembers(),
            )) ?: 'Aucun membre');

        yield AssociationField::new('hunts', 'Chasses')->hideOnForm();

        $team = $this->getContext()?->getEntity()->getInstance();

        yield Field::new('members', 'Designers')
            ->onlyOnForms()
            ->setFormType(EntityType::class)
            ->setFormTypeOptions([
                'mapped' => false,
                'class' => User::class,
                'multiple' => true,
                'required' => false,
                'choices' => $this->designers(),
                'choice_label' => fn (User $user) => self::userLabel($user),
                'data' => $team instanceof Team ? $team->getMembers() : [],
                'attr' => ['data-ea-widget' => 'ea-autocomplete'],
            ])
            ->setHelp('Attention ! Seuls les utilisateurs ayant le rôle Designer peuvent être ajoutés');

        $creating = Crud::PAGE_NEW === $pageName;
        yield Field::new('plainPassword', $creating ? 'Mot de passe' : 'Nouveau mot de passe')
            ->onlyOnForms()
            ->setFormType(PasswordType::class)
            ->setFormTypeOptions([
                'mapped' => false,
                'required' => $creating,
                'constraints' => $creating
                    ? [new NotBlank(message: 'Le mot de passe de l\'équipe est obligatoire.'), new StrongPassword()]
                    : [new StrongPassword()],
            ])
            ->setHelp(($creating ? 'Les concepteurs l\'utilisent pour rejoindre l\'équipe. ' : 'Laisser vide pour conserver le mot de passe actuel. ').'12 caractères minimum, dont une majuscule et un caractère spécial.');
    }

    public function createNewFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        return $this->captureSubmittedData(parent::createNewFormBuilder($entityDto, $formOptions, $context));
    }

    public function createEditFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        return $this->captureSubmittedData(parent::createEditFormBuilder($entityDto, $formOptions, $context));
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->hashPassword($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
        $this->syncMembers($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->hashPassword($entityInstance);
        $this->syncMembers($entityManager, $entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    private function captureSubmittedData(FormBuilderInterface $builder): FormBuilderInterface
    {
        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event): void {
            $members = $event->getForm()->get('members')->getData();
            $this->submittedMembers = null === $members ? [] : [...$members];

            $password = $event->getForm()->get('plainPassword')->getData();
            $this->submittedPassword = \is_string($password) && '' !== $password ? $password : null;
        });

        return $builder;
    }

    private function hashPassword(Team $team): void
    {
        if (null !== $this->submittedPassword) {
            $team->setPassword($this->passwordHasher->hashPassword($team, $this->submittedPassword));
        }
    }

    private function syncMembers(EntityManagerInterface $entityManager, Team $team): void
    {
        if (null === $this->submittedMembers) {
            return;
        }

        $wanted = $this->submittedMembers;

        foreach ($team->getBelongs()->toArray() as $belong) {
            if (!\in_array($belong->getParticipant(), $wanted, true)) {
                $team->removeBelong($belong);
                $belong->getParticipant()?->removeBelong($belong);
            }
        }

        $current = $team->getMembers();
        foreach ($wanted as $user) {
            if (!\in_array($user, $current, true)) {
                $belong = new Belong()->setTeam($team)->setParticipant($user);
                $team->addBelong($belong);
                $user->addBelong($belong);
                $entityManager->persist($belong);
            }
        }

        $entityManager->flush();
    }

    /** @return list<User> */
    private function designers(): array
    {
        $users = $this->userRepository->findBy([], ['lastName' => 'Demo', 'firstName' => 'Demo']);

        return array_values(array_filter(
            $users,
            fn (User $user) => \in_array('ROLE_DESIGNER', $user->getRoles(), true),
        ));
    }

    private static function userLabel(User $user): string
    {
        return sprintf('%s %s (%s)', $user->getFirstName(), $user->getLastName(), $user->getEmail());
    }
}
