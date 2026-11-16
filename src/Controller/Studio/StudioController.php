<?php

namespace App\Controller\Studio;

use App\Service\ActiveTeam;
use App\Twig\StudioExtension;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Entrée de l'espace concepteur.
 */
final class StudioController extends AbstractController
{
    #[Route('/studio', name: 'studio_home', methods: ['GET'])]
    public function home(ActiveTeam $activeTeam, StudioExtension $studio): Response
    {
        $tabs = array_column($studio->tabs(), 'route', 'key');

        // sans équipe, le concepteur commence par créer ou rejoindre une équipe
        if (null === $activeTeam->get() && isset($tabs['teams'])) {
            $this->addFlash('success', 'Bienvenue dans le Studio ! Commence par créer ton équipe de conception.');

            return $this->redirectToRoute($tabs['teams']);
        }

        if ([] !== $tabs) {
            return $this->redirectToRoute(reset($tabs));
        }

        return $this->render('studio/home.html.twig');
    }
}
