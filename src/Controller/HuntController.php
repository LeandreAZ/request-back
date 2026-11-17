<?php

namespace App\Controller;

use App\Entity\Hunt;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HuntController extends AbstractController
{
    #[Route('/hunt', name: 'app_hunt')]
    public function index(): Response
    {
        return $this->render('hunt/index.html.twig', [
            'controller_name' => 'HuntController',
        ]);
    }

    #[Route('/hunt/{id}', name: 'app_hunt_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Hunt $hunt): Response
    {
        return $this->render('hunt/show.html.twig', [
            'hunt' => $hunt,
        ]);
    }
}
