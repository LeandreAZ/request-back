<?php

namespace App\Controller;

use App\Entity\Hunt;
use App\Form\CreateHuntType;
use Doctrine\ORM\EntityManagerInterface;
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

    #[Route('/hunt/new', name: 'app_hunt_new')]
    public function create(EntityManagerInterface $entityManager): Response
    {
        $hunt = new Hunt();
        $form = $this->createForm(CreateHuntType::class, $hunt);
        if ($form->isSubmitted() && $form->isValid()) {
            $hunt->setAvailable(true);
            $entityManager->persist($hunt);
            $entityManager->flush();

            return $this->redirectToRoute('app_hunt');
        }

        return $this->render('hunt/_form.html.twig', [
            'form' => $form,
        ]);
    }

    //    #[Route('/huntList', name: 'app_hunt_list', methods: ['GET'])]
    //    public function showAll(HuntRepository $huntRepository): Response
    //    {
    //        $hunts = $huntRepository->findAllOrderedByDate();
    //
    //        return $this->render('advertisement/index.html.twig', [
    //            '$hunts' => $hunts,
    //        ]);
    //    }
}
