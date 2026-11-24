<?php

namespace App\Controller;

use App\Faq\DesignerFaq;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Questions fréquentes des concepteurs, ouvertes à tous pour qu'un futur concepteur puisse les lire.
 */
final class FaqController extends AbstractController
{
    #[Route('/faq', name: 'app_faq', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('studio/faq.html.twig', [
            'themes' => DesignerFaq::THEMES,
        ]);
    }
}
