<?php

namespace App\Service\PasswordReset;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Service de gestion du processus de réinitialisation de mot de passe par email.
 */
class PasswordResetService
{
    public function __construct(
        private UserRepository $userRepository,
        private EntityManagerInterface $em,
        private MailerInterface $mailer,
        private UserPasswordHasherInterface $passwordHasher,
        private UrlGeneratorInterface $urlGenerator
    ) {
    }

    /**
     * Génère un token de réinitialisation pour un utilisateur et envoie l'email
     * 
     * @param string $email Email de l'utilisateur
     * @return array ['success' => bool, 'message' => string, 'user' => ?User]
     */
    public function requestPasswordReset(string $email): array
    {
        $user = $this->userRepository->findOneBy(['email' => $email]);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'Aucun compte associé à cette adresse email.',
                'user' => null
            ];
        }

        // Générer un token unique
        $resetToken = bin2hex(random_bytes(32));
        $user->setResetToken($resetToken);
        $user->setResetTokenExpiresAt(new \DateTimeImmutable('+1 hour'));
        
        $this->em->flush();

        // Envoyer l'email
        try {
            $this->sendResetEmail($user, $resetToken);
            return [
                'success' => true,
                'message' => 'Un email de réinitialisation a été envoyé à ' . $user->getEmail(),
                'user' => $user
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur lors de l\'envoi de l\'email : ' . $e->getMessage(),
                'user' => $user
            ];
        }
    }

    /**
     * Valide un token de réinitialisation
     * 
     * @param string $token Token de réinitialisation
     * @return array ['valid' => bool, 'user' => ?User, 'message' => string]
     */
    public function validateResetToken(string $token): array
    {
        $user = $this->userRepository->findOneBy(['resetToken' => $token]);

        if (!$user) {
            return [
                'valid' => false,
                'user' => null,
                'message' => 'Ce lien de réinitialisation est invalide ou a expiré.'
            ];
        }

        if (!$user->getResetTokenExpiresAt() || $user->getResetTokenExpiresAt() < new \DateTimeImmutable()) {
            return [
                'valid' => false,
                'user' => null,
                'message' => 'Ce lien de réinitialisation est invalide ou a expiré.'
            ];
        }

        return [
            'valid' => true,
            'user' => $user,
            'message' => ''
        ];
    }

    /**
     * Valide et réinitialise le mot de passe d'un utilisateur
     * 
     * @param User $user L'utilisateur
     * @param string $newPassword Nouveau mot de passe
     * @param string $confirmPassword Confirmation du mot de passe
     * @return array ['success' => bool, 'message' => string]
     */
    public function resetPassword(User $user, string $newPassword, string $confirmPassword): array
    {
        // Validation de la longueur du mot de passe
        if (strlen($newPassword) < 8) {
            return [
                'success' => false,
                'message' => 'Le mot de passe doit contenir au moins 8 caractères.'
            ];
        }

        // Validation de la correspondance des mots de passe
        if ($newPassword !== $confirmPassword) {
            return [
                'success' => false,
                'message' => 'Les mots de passe ne correspondent pas.'
            ];
        }

        // Mettre à jour le mot de passe
        $hashedPassword = $this->passwordHasher->hashPassword($user, $newPassword);
        $user->setPassword($hashedPassword);
        $user->setResetToken(null);
        $user->setResetTokenExpiresAt(null);
        $user->setUpdatedAt(new \DateTimeImmutable());

        $this->em->flush();

        return [
            'success' => true,
            'message' => 'Votre mot de passe a été réinitialisé avec succès.'
        ];
    }

    /**
     * Envoie l'email de réinitialisation de mot de passe
     * 
     * @param User $user L'utilisateur
     * @param string $resetToken Le token de réinitialisation
     * @throws \Exception Si l'envoi échoue
     */
    private function sendResetEmail(User $user, string $resetToken): void
    {
        $resetUrl = $this->urlGenerator->generate(
            'app_reset_password',
            ['token' => $resetToken],
            UrlGeneratorInterface::ABSOLUTE_URL
        );

        $email = (new TemplatedEmail())
            ->from('no.reply.smart.campus.17@gmail.com')
            ->to($user->getEmail())
            ->subject('Réinitialisation de votre mot de passe - Smart Campus')
            ->htmlTemplate('emails/password_reset.html.twig')
            ->context([
                'resetUrl' => $resetUrl,
                'user' => $user,
                'expiresAt' => $user->getResetTokenExpiresAt(),
            ]);

        $this->mailer->send($email);
    }
}
