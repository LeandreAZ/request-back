<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    /**
     * La page d'accueil du back est la liste des chasses du studio.
     */
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        return $this->redirectToRoute('studio_hunt_index');
    }
}
