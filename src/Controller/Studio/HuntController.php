<?php

namespace App\Controller\Studio;

use App\Entity\Hunt;
use App\Form\Studio\HuntType;
use App\Security\Voter\TeamMemberVoter;
use App\Service\ActiveTeam;
use App\Service\ImageUploader;
use App\Service\QrCodeManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Chasses de l'équipe active.
 */
#[Route('/studio/hunts', name: 'studio_hunt_')]
final class HuntController extends AbstractController
{
    public function __construct(
        private readonly ActiveTeam $activeTeam,
        private readonly EntityManagerInterface $entityManager,
        private readonly ImageUploader $imageUploader,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly QrCodeManager $qrCodeManager,
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        $team = $this->activeTeam->get();
        if (null === $team) {
            return $this->redirectToRoute('studio_home');
        }

        $hunts = $team->getHunts()->toArray();
        usort($hunts, fn (Hunt $a, Hunt $b) => $b->getDateStart() <=> $a->getDateStart());

        return $this->render('studio/hunt/index.html.twig', [
            'team' => $team,
            'hunts' => $hunts,
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $team = $this->activeTeam->get();
        if (null === $team) {
            return $this->redirectToRoute('studio_home');
        }

        $hunt = new Hunt()->setAvailable(false)->setIsIndividual(true);
        $form = $this->createForm(HuntType::class, $hunt);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // l'équipe organisatrice est toujours l'équipe active, quoi qu'envoie le formulaire
            $hunt->setTeam($team);
            $this->applyFiles($form, $hunt);
            $this->entityManager->persist($hunt);
            $this->entityManager->flush();

            $this->addFlash('success', \sprintf('La chasse « %s » est créée. Ajoute-lui maintenant ses énigmes.', $hunt->getLabel()));

            return $this->redirectToRoute('studio_hunt_index');
        }

        return $this->render('studio/hunt/form.html.twig', [
            'form' => $form,
            'hunt' => $hunt,
            'team' => $team,
        ], new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Hunt $hunt, Request $request): Response
    {
        $this->denyAccessUnlessGranted(TeamMemberVoter::MANAGE, $hunt);

        $form = $this->createForm(HuntType::class, $hunt);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->applyFiles($form, $hunt);
            $this->entityManager->flush();

            $this->addFlash('success', \sprintf('La chasse « %s » est mise à jour.', $hunt->getLabel()));

            return $this->redirectToRoute('studio_hunt_index');
        }

        return $this->render('studio/hunt/form.html.twig', [
            'form' => $form,
            'hunt' => $hunt,
            'team' => $hunt->getTeam(),
        ], new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/{id}/publish', name: 'publish', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function publish(Hunt $hunt, Request $request): Response
    {
        $this->denyAccessUnlessGranted(TeamMemberVoter::MANAGE, $hunt);

        if ($this->isCsrfTokenValid('publish_hunt_'.$hunt->getId(), $request->request->getString('_token'))) {
            $hunt->setAvailable(!$hunt->isAvailable());
            $this->entityManager->flush();
            $this->addFlash('success', \sprintf(
                $hunt->isAvailable() ? 'La chasse « %s » est publiée.' : 'La chasse « %s » n\'est plus visible par les participants.',
                $hunt->getLabel(),
            ));
        }

        return $this->redirectToRoute('studio_hunt_index');
    }

    #[Route('/{id}/delete', name: 'delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Hunt $hunt, Request $request): Response
    {
        $this->denyAccessUnlessGranted(TeamMemberVoter::MANAGE, $hunt);

        if (!$this->isCsrfTokenValid('delete_hunt_'.$hunt->getId(), $request->request->getString('_token'))) {
            return $this->redirectToRoute('studio_hunt_index');
        }

        if (self::hasPlayers($hunt)) {
            $this->addFlash('danger', 'Suppression impossible : des participants sont inscrits à cette chasse.');

            return $this->redirectToRoute('studio_hunt_index');
        }

        $this->imageUploader->remove($hunt->getImage());
        foreach ($hunt->getRiddles() as $riddle) {
            $this->imageUploader->remove($riddle->getLocationImage());
            $this->qrCodeManager->remove($riddle);
        }
        $this->entityManager->remove($hunt);
        $this->entityManager->flush();

        $this->addFlash('success', \sprintf('La chasse « %s » est supprimée.', $hunt->getLabel()));

        return $this->redirectToRoute('studio_hunt_index');
    }

    /**
     * des joueurs sont inscrits, seuls ou en équipe.
     */
    public static function hasPlayers(Hunt $hunt): bool
    {
        return !$hunt->getParticipations()->isEmpty() || !$hunt->getCompetes()->isEmpty();
    }

    /**
     * @param FormInterface<mixed> $form
     */
    private function applyFiles(FormInterface $form, Hunt $hunt): void
    {
        $image = $form->get('image')->getData();
        if ($image instanceof UploadedFile) {
            $this->imageUploader->remove($hunt->getImage());
            $hunt->setImage($this->imageUploader->store($image, 'hunts'));
        }

        $code = $form->get('accessCode')->getData();
        if (\is_string($code) && '' !== trim($code)) {
            $hunt->setPassword($this->passwordHasher->hashPassword($hunt, trim($code)));
        } elseif ($form->has('removeAccessCode') && true === $form->get('removeAccessCode')->getData()) {
            $hunt->setPassword(null);
        }
    }
}
