<?php

namespace App\Controller;

use App\Entity\Hunt;
use App\Entity\Riddle;
use App\Form\CreateRiddleType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/hunt/{huntId}/riddle', requirements: ['huntId' => '\d+'])]
class RiddleController extends AbstractController
{
    #[Route('/new', name: 'app_riddle_new', methods: ['GET', 'POST'])]
    public function new(
        #[MapEntity(id: 'huntId')] Hunt $hunt,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        $riddle = new Riddle();
        $riddle->setHunt($hunt);

        // Définition automatique du numéro de l'étape
        $nextOrder = count($hunt->getRiddles()) + 1;
        $riddle->setRiddleOrder($nextOrder);

        $form = $this->createForm(CreateRiddleType::class, $riddle);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('locationImage')->getData();

            if ($imageFile) {
                $newFilename = bin2hex(random_bytes(8)).'.'.$imageFile->guessExtension();
                $imageFile->move(
                    $this->getParameter('kernel.project_dir').'/public/uploads/riddles',
                    $newFilename
                );
                $riddle->setLocationImage($newFilename);
            }

            $entityManager->persist($riddle);
            $entityManager->flush();

            $this->addFlash('success', 'Énigme ajoutée avec succès !');

            return $this->redirectToRoute('app_hunt_show', [
                'id' => $hunt->getId(),
            ]);
        }

        return $this->render('riddle/new.html.twig', [
            'hunt' => $hunt,
            'form' => $form,
            'stepNumber' => $nextOrder,
        ]);
    }
}
