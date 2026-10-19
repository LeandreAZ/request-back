<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'app_profile', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(): Response
    {
        return $this->render('profile/profile.html.twig');
    }

    #[Route('/profile', name: 'app_profile_update', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function update(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        ValidatorInterface $validator,
    ): Response {
        if (!$this->isCsrfTokenValid('profile_update', $request->request->getString('_token'))) {
            $this->addFlash('profile_error', 'Session expirée, veuillez réessayer.');

            return $this->redirectToRoute('app_profile');
        }

        /** @var User $user */
        $user = $this->getUser();

        $firstName = trim($request->request->getString('firstName'));
        $lastName = trim($request->request->getString('lastName'));
        $email = trim($request->request->getString('email'));
        $plainPassword = $request->request->getString('plainPassword');

        $errors = [];
        if ('' === $firstName) {
            $errors[] = 'Le prénom est obligatoire.';
        }
        if ('' === $lastName) {
            $errors[] = 'Le nom est obligatoire.';
        }
        if ('' === $email) {
            $errors[] = 'L\'adresse e-mail est obligatoire.';
        }

        // Mot de passe : uniquement s'il est rempli, mêmes règles qu'à l'inscription
        if ('' !== $plainPassword) {
            if (mb_strlen($plainPassword) < 12) {
                $errors[] = 'Votre mot de passe doit contenir au moins 12 caractères.';
            } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z\d]).+$/', $plainPassword)) {
                $errors[] = 'Le mot de passe doit contenir au moins une majuscule, une minuscule, un chiffre et un caractère spécial.';
            }
        }

        if (!$errors) {
            $user->setFirstName($firstName);
            $user->setLastName($lastName);
            $user->setEmail($email);

            // Contraintes de l'entité : format e-mail, longueurs, e-mail déjà utilisé
            foreach ($validator->validate($user) as $violation) {
                $errors[] = $violation->getMessage();
            }
        }

        if ($errors) {
            $entityManager->refresh($user);
            foreach ($errors as $error) {
                $this->addFlash('profile_error', $error);
            }

            return $this->redirectToRoute('app_profile');
        }

        if ('' !== $plainPassword) {
            $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));
        }

        $entityManager->flush();
        $this->addFlash('profile_success', 'Vos informations ont bien été mises à jour.');

        return $this->redirectToRoute('app_profile');
    }
}
