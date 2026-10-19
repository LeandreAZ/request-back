<?php

namespace App\Controller\Admin;

use App\Repository\ParticipateRepository;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * liste des participations.
 */
class ParticipationController extends AbstractController
{
    #[AdminRoute('/participations', name: 'participations')]
    public function index(ParticipateRepository $participateRepository): Response
    {
        return $this->render('admin/participations.html.twig', [
            'participations' => $participateRepository->findBy([], ['hunt' => 'ASC', 'score' => 'ASC']),
        ]);
    }
}
