<?php

namespace App\Service\ResetDefaultPassword;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Service utilitaire pour réinitialiser les comptes de démonstration (CM et Technicien).
 */
class ResetDefaultPasswordService
{
    private const DEFAULT_PASSWORD = 'password123';
    private const CM_EMAIL = 'chargerdemission@yahoo.com';
    private const TECH_EMAIL = 'technicien.smartcampus@yahoo.com';

    public function __construct(
        private UserRepository $userRepository,
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $passwordHasher
    ) {
    }

    /**
     * Réinitialise les mots de passe des comptes de test (CM et Technicien)
     * 
     * @return array ['success' => bool, 'resetAccounts' => array]
     */
    public function resetDefaultPasswords(): array
    {
        $resetAccounts = [];

        // Réinitialiser le mot de passe du CM
        $userCM = $this->userRepository->findOneBy(['email' => self::CM_EMAIL]);
        if ($userCM) {
            $this->resetUserPassword($userCM, self::DEFAULT_PASSWORD);
            $resetAccounts[] = [
                'role' => 'Chargé de Mission (CM)',
                'email' => self::CM_EMAIL,
                'password' => self::DEFAULT_PASSWORD
            ];
        }

        // Réinitialiser le mot de passe du Technicien
        $userTech = $this->userRepository->findOneBy(['email' => self::TECH_EMAIL]);
        if ($userTech) {
            $this->resetUserPassword($userTech, self::DEFAULT_PASSWORD);
            $resetAccounts[] = [
                'role' => 'Technicien',
                'email' => self::TECH_EMAIL,
                'password' => self::DEFAULT_PASSWORD
            ];
        }

        $this->em->flush();

        return [
            'success' => !empty($resetAccounts),
            'resetAccounts' => $resetAccounts
        ];
    }

    /**
     * Réinitialise le mot de passe d'un utilisateur
     * 
     * @param object $user L'utilisateur
     * @param string $plainPassword Le mot de passe en clair
     */
    private function resetUserPassword(object $user, string $plainPassword): void
    {
        $hashedPassword = $this->passwordHasher->hashPassword($user, $plainPassword);
        $user->setPassword($hashedPassword);
        $user->setResetToken(null);
        $user->setResetTokenExpiresAt(null);
    }
}
