<?php

namespace App\Controller\Connexion;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class ChangePasswordController extends AbstractController
{
    #[Route('/mon-compte', name: 'app_change_password')]
    public function monCompte(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        if ($request->isMethod('POST')) {
            $action = $request->request->get('action');

            if ($action === 'update_profile') {
                // Mise à jour du profil (nom, prénom)
                $nom = trim($request->request->get('nom'));
                $prenom = trim($request->request->get('prenom'));

                if (empty($nom) || empty($prenom)) {
                    $this->addFlash('error', 'Le nom et le prénom sont obligatoires.');
                    return $this->redirectToRoute('app_change_password');
                }

                $user->setNom($nom);
                $user->setPrenom($prenom);
                $user->setUpdatedAt(new \DateTimeImmutable());

                $entityManager->flush();

                $this->addFlash('success', 'Vos informations ont été modifiées avec succès.');
                return $this->redirectToRoute('app_change_password');
            }

            if ($action === 'change_password') {
                // Changement de mot de passe
                $oldPassword = $request->request->get('old_password');
                $newPassword = $request->request->get('new_password');
                $confirmPassword = $request->request->get('confirm_password');

                // Validate old password
                if (!$passwordHasher->isPasswordValid($user, $oldPassword)) {
                    $this->addFlash('error', 'L\'ancien mot de passe est incorrect.');
                    return $this->redirectToRoute('app_change_password');
                }

                // Validate new password length
                if (strlen($newPassword) < 8) {
                    $this->addFlash('error', 'Le nouveau mot de passe doit contenir au moins 8 caractères.');
                    return $this->redirectToRoute('app_change_password');
                }

                // Validate password confirmation
                if ($newPassword !== $confirmPassword) {
                    $this->addFlash('error', 'Les mots de passe ne correspondent pas.');
                    return $this->redirectToRoute('app_change_password');
                }

                // Hash and update password
                $hashedPassword = $passwordHasher->hashPassword($user, $newPassword);
                $user->setPassword($hashedPassword);
                $user->setUpdatedAt(new \DateTimeImmutable());

                $entityManager->flush();

                $this->addFlash('success', 'Votre mot de passe a été modifié avec succès.');
                return $this->redirectToRoute('app_change_password');
            }
        }

        return $this->render('security/change_password.html.twig');
    }
}
