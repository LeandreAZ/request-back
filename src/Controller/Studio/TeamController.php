<?php

namespace App\Controller\Studio;

use App\Entity\Belong;
use App\Entity\Team;
use App\Entity\User;
use App\Form\Studio\TeamType;
use App\Repository\TeamRepository;
use App\Security\Voter\TeamMemberVoter;
use App\Service\ActiveTeam;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Équipes de conception du concepteur connecté.
 */
#[Route('/studio/teams', name: 'studio_team_')]
final class TeamController extends AbstractController
{
    public function __construct(
        private readonly ActiveTeam $activeTeam,
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(TeamRepository $teamRepository): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('studio/team/index.html.twig', [
            'teams' => $teamRepository->findByMemberWithMembers($user),
            'active' => $this->activeTeam->get(),
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $team = new Team()->setFounder($user);

        $form = $this->createForm(TeamType::class, $team);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();
            $team->setPassword($passwordHasher->hashPassword($team, $plainPassword));

            // le créateur est fondateur et membre de l'équipe
            $belong = new Belong()->setTeam($team)->setParticipant($user);
            $team->addBelong($belong);
            $user->addBelong($belong);

            $entityManager->persist($team);
            $entityManager->persist($belong);
            $entityManager->flush();

            $this->activeTeam->set($team);
            $this->addFlash('success', \sprintf('L\'équipe « %s » est créée, c\'est maintenant ton équipe active.', $team->getLabel()));

            return $this->redirectToRoute('studio_team_index');
        }

        return $this->render('studio/team/new.html.twig', [
            'form' => $form,
        ], new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/{id}/activate', name: 'activate', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function activate(Team $team, Request $request): Response
    {
        $this->denyAccessUnlessGranted(TeamMemberVoter::MANAGE, $team);

        if ($this->isCsrfTokenValid('activate_team_'.$team->getId(), $request->request->getString('_token'))) {
            $this->activeTeam->set($team);
            $this->addFlash('success', \sprintf('Tu travailles maintenant pour l\'équipe « %s ».', $team->getLabel()));
        }

        return $this->redirectToRoute('studio_home');
    }
}
