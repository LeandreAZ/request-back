<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    public function index(): Response
    {
        // c'est la route vers lequel est redirigé l'administrateur en premier
        return $this->render('admin/dashboard.html.twig');
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle("Re'Quest");
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Dashboard', 'fa fa-home');
        yield MenuItem::section('Administration');
        yield MenuItem::linkTo(UserCrudController::class, 'Utilisateurs', 'fa fa-users');
        yield MenuItem::linkTo(TeamCrudController::class, 'Équipes de conception', 'fa fa-people-group');
        yield MenuItem::linkTo(HuntCrudController::class, 'Chasses', 'fa fa-map');
        yield MenuItem::linkTo(RiddleCrudController::class, 'Énigmes', 'fa fa-puzzle-piece');
        yield MenuItem::linkTo(ChoiceCrudController::class, 'Choix', 'fa fa-list');
        yield MenuItem::linkToRoute('Participations', 'fa fa-flag-checkered', 'admin_participations');
        yield MenuItem::linkTo(CrewCrudController::class, 'Équipes de joueurs', 'fa fa-user-group');
        yield MenuItem::linkToRoute('Participations des équipes', 'fa fa-trophy', 'admin_crew_participations');
    }
}
