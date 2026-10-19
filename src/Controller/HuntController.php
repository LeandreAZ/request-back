<?php

namespace App\Controller;

use App\Entity\Hunt;
use App\Form\CreateHuntType;
use App\Repository\HuntRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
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

    #[Route('/hunt/all', name: 'all_hunts', methods: ['GET'])]
    public function showAll(HuntRepository $huntRepository): Response
    {
        $hunts = $huntRepository->findAllOrderedByTitle();

        return $this->render('hunt/showAll.html.twig', [
            'hunts' => $hunts,
        ]);
    }

    #[Route('/hunt/new', name: 'app_hunt_new')]
    public function create(Request $request, EntityManagerInterface $entityManager): Response
    {
        $hunt = new Hunt();
        $form = $this->createForm(CreateHuntType::class, $hunt);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('image')->getData();

            if ($imageFile) {
                $newFilename = bin2hex(random_bytes(8)).'.'.$imageFile->guessExtension();
                $imageFile->move(
                    $this->getParameter('kernel.project_dir').'/public/uploads/hunts',
                    $newFilename
                );
                $hunt->setImage($newFilename);
            }
            $hunt->setAvailable(true);
            $entityManager->persist($hunt);
            $entityManager->flush();

            return $this->redirectToRoute('app_hunt_show', [
                'id' => $hunt->getId(),
            ]);
        }

        return $this->render('hunt/new.html.twig', [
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
