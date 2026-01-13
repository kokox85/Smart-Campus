<?php

namespace App\Service\ChangePassword;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Service de gestion du changement de mot de passe et de la mise à jour du profil.
 */
class ChangePasswordService
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher,
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Met à jour le profil d'un utilisateur (nom et prénom)
     * 
     * @param User $user L'utilisateur
     * @param string $nom Le nom
     * @param string $prenom Le prénom
     * @return array ['success' => bool, 'message' => string]
     */
    public function updateProfile(User $user, string $nom, string $prenom): array
    {
        $nom = trim($nom);
        $prenom = trim($prenom);

        if (empty($nom) || empty($prenom)) {
            return [
                'success' => false,
                'message' => 'Le nom et le prénom sont obligatoires.'
            ];
        }

        $user->setNom($nom);
        $user->setPrenom($prenom);
        $user->setUpdatedAt(new \DateTimeImmutable());

        $this->entityManager->flush();

        return [
            'success' => true,
            'message' => 'Vos informations ont été modifiées avec succès.'
        ];
    }

    /**
     * Change le mot de passe d'un utilisateur
     * 
     * @param User $user L'utilisateur
     * @param string $oldPassword L'ancien mot de passe
     * @param string $newPassword Le nouveau mot de passe
     * @param string $confirmPassword La confirmation du nouveau mot de passe
     * @return array ['success' => bool, 'message' => string]
     */
    public function changePassword(
        User $user,
        string $oldPassword,
        string $newPassword,
        string $confirmPassword
    ): array {
        // Valider l'ancien mot de passe
        if (!$this->passwordHasher->isPasswordValid($user, $oldPassword)) {
            return [
                'success' => false,
                'message' => 'L\'ancien mot de passe est incorrect.'
            ];
        }

        // Valider la longueur du nouveau mot de passe
        if (strlen($newPassword) < 8) {
            return [
                'success' => false,
                'message' => 'Le nouveau mot de passe doit contenir au moins 8 caractères.'
            ];
        }

        // Valider la confirmation du mot de passe
        if ($newPassword !== $confirmPassword) {
            return [
                'success' => false,
                'message' => 'Les mots de passe ne correspondent pas.'
            ];
        }

        // Hasher et mettre à jour le mot de passe
        $hashedPassword = $this->passwordHasher->hashPassword($user, $newPassword);
        $user->setPassword($hashedPassword);
        $user->setUpdatedAt(new \DateTimeImmutable());

        $this->entityManager->flush();

        return [
            'success' => true,
            'message' => 'Votre mot de passe a été modifié avec succès.'
        ];
    }
}
