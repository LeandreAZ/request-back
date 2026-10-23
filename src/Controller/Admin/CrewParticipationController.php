<?php

namespace App\Controller\Admin;

use App\Repository\CompeteRepository;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * liste des participations des équipes de joueurs aux chasses en équipe.
 */
class CrewParticipationController extends AbstractController
{
    #[AdminRoute('/crew-participations', name: 'crew_participations')]
    public function index(CompeteRepository $competeRepository): Response
    {
        return $this->render('admin/crew_participations.html.twig', [
            'participations' => $competeRepository->findAllWithProgress(),
        ]);
    }
}
