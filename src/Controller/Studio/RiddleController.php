<?php

namespace App\Controller\Studio;

use App\Entity\Hunt;
use App\Entity\Riddle;
use App\Enum\RiddleDifficulty;
use App\Enum\RiddleType;
use App\Form\Studio\Riddle\GpsRiddleType;
use App\Form\Studio\Riddle\MultipleChoiceRiddleType;
use App\Form\Studio\Riddle\QrCodeRiddleType;
use App\Form\Studio\Riddle\TextRiddleType;
use App\Repository\RiddleRepository;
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
use Symfony\Component\Routing\Attribute\Route;

/**
 * Énigmes des chasses de l'équipe : liste, choix de la catégorie, un formulaire par catégorie.
 */
#[Route('/studio', name: 'studio_riddle_')]
final class RiddleController extends AbstractController
{
    public const CATEGORIES = [
        'text' => ['type' => RiddleType::TEXT, 'form' => TextRiddleType::class, 'label' => 'Texte', 'description' => 'Réponse libre saisie par le participant, comparée à la solution enregistrée.'],
        'multiple_choice' => ['type' => RiddleType::MULTIPLE_CHOICE, 'form' => MultipleChoiceRiddleType::class, 'label' => 'QCM', 'description' => 'Le participant choisit une réponse parmi plusieurs propositions.'],
        'qr_code' => ['type' => RiddleType::QR_CODE, 'form' => QrCodeRiddleType::class, 'label' => 'QR Code', 'description' => 'Le participant scanne un QR code affiché sur place.'],
        'gps' => ['type' => RiddleType::GPS, 'form' => GpsRiddleType::class, 'label' => 'GPS', 'description' => 'La position du participant valide automatiquement l\'énigme.'],
    ];

    public function __construct(
        private readonly ActiveTeam $activeTeam,
        private readonly EntityManagerInterface $entityManager,
        private readonly ImageUploader $imageUploader,
        private readonly QrCodeManager $qrCodeManager,
    ) {
    }

    /**
     * onglet « Énigmes » : choisir la chasse dont on gère les énigmes.
     */
    #[Route('/riddles', name: 'hunts', methods: ['GET'])]
    public function hunts(): Response
    {
        $team = $this->activeTeam->get();
        if (null === $team) {
            return $this->redirectToRoute('studio_home');
        }

        $hunts = $team->getHunts()->toArray();
        if (1 === \count($hunts)) {
            return $this->redirectToRoute('studio_riddle_index', ['id' => $hunts[0]->getId()]);
        }
        usort($hunts, fn (Hunt $a, Hunt $b) => $b->getDateStart() <=> $a->getDateStart());

        return $this->render('studio/riddle/hunts.html.twig', [
            'team' => $team,
            'hunts' => $hunts,
        ]);
    }

    #[Route('/hunts/{id}/riddles', name: 'index', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function index(Hunt $hunt): Response
    {
        $this->denyAccessUnlessGranted(TeamMemberVoter::MANAGE, $hunt);

        $riddles = $hunt->getRiddles()->toArray();
        usort($riddles, fn (Riddle $a, Riddle $b) => $a->getRiddleOrder() <=> $b->getRiddleOrder());

        return $this->render('studio/riddle/index.html.twig', [
            'hunt' => $hunt,
            'riddles' => $riddles,
            'locked' => HuntController::hasPlayers($hunt),
            'categories' => self::CATEGORIES,
        ]);
    }

    #[Route('/hunts/{id}/riddles/new', name: 'category', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function category(Hunt $hunt): Response
    {
        $this->denyAccessUnlessGranted(TeamMemberVoter::MANAGE, $hunt);
        if ($this->refuseWhenLocked($hunt)) {
            return $this->redirectToRoute('studio_riddle_index', ['id' => $hunt->getId()]);
        }

        return $this->render('studio/riddle/category.html.twig', [
            'hunt' => $hunt,
            'categories' => self::CATEGORIES,
        ]);
    }

    #[Route('/hunts/{id}/riddles/new/{category}', name: 'new', requirements: ['id' => '\d+', 'category' => 'text|multiple_choice|qr_code|gps'], methods: ['GET', 'POST'])]
    public function new(Hunt $hunt, string $category, Request $request, RiddleRepository $riddleRepository): Response
    {
        $this->denyAccessUnlessGranted(TeamMemberVoter::MANAGE, $hunt);
        if ($this->refuseWhenLocked($hunt)) {
            return $this->redirectToRoute('studio_riddle_index', ['id' => $hunt->getId()]);
        }

        $riddle = new Riddle()
            ->setHunt($hunt)
            ->setType(self::CATEGORIES[$category]['type'])
            ->setRiddleOrder($riddleRepository->nextOrder($hunt))
            ->setDifficulty(RiddleDifficulty::intermediate);
        $riddle->setMalus($riddle->hasPenalty() ? 30 : 0);

        $form = $this->createForm(self::CATEGORIES[$category]['form'], $riddle);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $hunt->addRiddle($riddle);
            $this->save($form, $riddle);
            $this->addFlash('success', \sprintf('L\'énigme « %s » est ajoutée.', $riddle->getTitle()));

            return $this->redirectToRoute('studio_riddle_index', ['id' => $hunt->getId()]);
        }

        return $this->render('studio/riddle/form.html.twig', [
            'form' => $form,
            'riddle' => $riddle,
            'hunt' => $hunt,
            'category' => self::CATEGORIES[$category],
        ], new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/riddles/{id}/edit', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Riddle $riddle, Request $request): Response
    {
        $this->denyAccessUnlessGranted(TeamMemberVoter::MANAGE, $riddle);

        /** @var Hunt $hunt */
        $hunt = $riddle->getHunt();
        $category = self::CATEGORIES[$riddle->getType()->value ?? 'text'];

        $form = $this->createForm($category['form'], $riddle, [
            'structure_locked' => HuntController::hasPlayers($hunt),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->save($form, $riddle);
            $this->addFlash('success', \sprintf('L\'énigme « %s » est mise à jour.', $riddle->getTitle()));

            return $this->redirectToRoute('studio_riddle_index', ['id' => $hunt->getId()]);
        }

        return $this->render('studio/riddle/form.html.twig', [
            'form' => $form,
            'riddle' => $riddle,
            'hunt' => $hunt,
            'category' => $category,
        ], new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/riddles/{id}/delete', name: 'delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Riddle $riddle, Request $request): Response
    {
        $this->denyAccessUnlessGranted(TeamMemberVoter::MANAGE, $riddle);

        /** @var Hunt $hunt */
        $hunt = $riddle->getHunt();
        if ($this->isCsrfTokenValid('delete_riddle_'.$riddle->getId(), $request->request->getString('_token'))
            && !$this->refuseWhenLocked($hunt)) {
            $this->imageUploader->remove($riddle->getLocationImage());
            $this->qrCodeManager->remove($riddle);
            $hunt->removeRiddle($riddle);
            $this->entityManager->remove($riddle);
            $this->entityManager->flush();
            $this->addFlash('success', \sprintf('L\'énigme « %s » est supprimée.', $riddle->getTitle()));
        }

        return $this->redirectToRoute('studio_riddle_index', ['id' => $hunt->getId()]);
    }

    /**
     * aperçu du QR code pendant la saisie de la solution : généré à la volée, rien n'est enregistré.
     */
    #[Route('/riddles/qr-preview', name: 'qr_preview', methods: ['GET'])]
    public function qrPreview(Request $request): Response
    {
        $text = trim($request->query->getString('text'));
        if ('' === $text) {
            return new Response(status: Response::HTTP_NO_CONTENT);
        }
        // même limite que la colonne solution
        if (mb_strlen($text) > 255) {
            return new Response(status: Response::HTTP_BAD_REQUEST);
        }

        return new Response($this->qrCodeManager->render($text), headers: [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * des joueurs ont commencé la chasse : ajouter ou retirer une énigme changerait leur parcours.
     */
    private function refuseWhenLocked(Hunt $hunt): bool
    {
        if (!HuntController::hasPlayers($hunt)) {
            return false;
        }

        $this->addFlash('danger', 'Des joueurs sont inscrits à cette chasse : on ne peut plus ajouter ni supprimer d\'énigme.');

        return true;
    }

    /**
     * @param FormInterface<mixed> $form
     */
    private function save(FormInterface $form, Riddle $riddle): void
    {
        $image = $form->get('locationImage')->getData();
        if ($image instanceof UploadedFile) {
            $this->imageUploader->remove($riddle->getLocationImage());
            $riddle->setLocationImage($this->imageUploader->store($image, 'riddles'));
        } elseif ($form->has('removeLocationImage') && true === $form->get('removeLocationImage')->getData()) {
            $this->imageUploader->remove($riddle->getLocationImage());
            $riddle->setLocationImage(null);
        }

        // un texte vide n'est pas un énoncé
        if ('' === trim((string) $riddle->getLocationText())) {
            $riddle->setLocationText(null);
        }

        $this->qrCodeManager->sync($riddle);

        foreach ($riddle->getChoices() as $choice) {
            $this->entityManager->persist($choice);
        }
        $this->entityManager->persist($riddle);
        $this->entityManager->flush();
    }
}
