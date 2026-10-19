<?php

namespace App\Controller;

use App\Entity\Hunt;
use App\Entity\Riddle;
use App\Form\CreateRiddleType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Filesystem\Filesystem;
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

    #[Route('/{id}/edit', name: 'app_riddle_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(
        Riddle $riddle,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        $hunt = $riddle->getHunt();
        $form = $this->createForm(CreateRiddleType::class, $riddle);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('locationImage')->getData();

            if ($imageFile) {
                $filesystem = new Filesystem();
                $uploadsDir = $this->getParameter('kernel.project_dir').'/public/uploads/riddles';

                // Suppression de l'ancienne image si elle existe
                if ($riddle->getLocationImage()) {
                    $oldImagePath = $uploadsDir.'/'.$riddle->getLocationImage();
                    if ($filesystem->exists($oldImagePath)) {
                        $filesystem->remove($oldImagePath);
                    }
                }

                // Sauvegarde de la nouvelle image
                $newFilename = bin2hex(random_bytes(8)).'.'.$imageFile->guessExtension();
                $imageFile->move($uploadsDir, $newFilename);
                $riddle->setLocationImage($newFilename);
            }

            $entityManager->flush();

            $this->addFlash('success', 'Énigme mise à jour avec succès !');

            return $this->redirectToRoute('app_hunt_show', [
                'id' => $hunt->getId(),
            ]);
        }

        return $this->render('riddle/edit.html.twig', [
            'hunt' => $hunt,
            'riddle' => $riddle,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_riddle_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        Riddle $riddle,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        $hunt = $riddle->getHunt();

        // Vérification du token CSRF
        if ($this->isCsrfTokenValid('delete_riddle_'.$riddle->getId(), $request->request->get('_token'))) {
            // Suppression de l'image physique du disque
            if ($riddle->getLocationImage()) {
                $filesystem = new Filesystem();
                $imagePath = $this->getParameter('kernel.project_dir').'/public/uploads/riddles/'.$riddle->getLocationImage();
                if ($filesystem->exists($imagePath)) {
                    $filesystem->remove($imagePath);
                }
            }

            $entityManager->remove($riddle);
            $entityManager->flush();

            $this->addFlash('success', 'L\'énigme a été supprimée.');
        }

        return $this->redirectToRoute('app_hunt_show', [
            'id' => $hunt->getId(),
        ]);
    }
}
