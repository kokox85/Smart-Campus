<?php

namespace App\Controller\Connexion;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class ResetDefaultPasswordController extends AbstractController
{
    #[Route('/admin/reset-default-passwords', name: 'app_reset_default_passwords')]
    public function resetDefaultPasswords(
        UserRepository $userRepository,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        // Réinitialiser le mot de passe du CM
        $userCM = $userRepository->findOneBy(['email' => 'chargerdemission@yahoo.com']);
        if ($userCM) {
            $userCM->setPassword($passwordHasher->hashPassword($userCM, 'password123'));
            $userCM->setResetToken(null);
            $userCM->setResetTokenExpiresAt(null);
        }

        // Réinitialiser le mot de passe du Technicien
        $userTech = $userRepository->findOneBy(['email' => 'technicien.smartcampus@yahoo.com']);
        if ($userTech) {
            $userTech->setPassword($passwordHasher->hashPassword($userTech, 'password123'));
            $userTech->setResetToken(null);
            $userTech->setResetTokenExpiresAt(null);
        }

        $em->flush();

        return new Response('
            <!DOCTYPE html>
            <html lang="fr">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Mots de passe réinitialisés</title>
                <style>
                    * { margin: 0; padding: 0; box-sizing: border-box; }
                    body {
                        font-family: Arial, sans-serif;
                        background: linear-gradient(135deg, #6ba6b6 0%, #4a8a9a 100%);
                        min-height: 100vh;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        padding: 20px;
                    }
                    .success-container {
                        background: white;
                        border-radius: 12px;
                        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
                        max-width: 500px;
                        padding: 40px;
                        text-align: center;
                    }
                    .icon { font-size: 4em; margin-bottom: 20px; }
                    h1 { color: #27ae60; margin-bottom: 20px; font-size: 1.8em; }
                    .info-box {
                        background: #f8f9fa;
                        padding: 20px;
                        border-radius: 8px;
                        margin: 20px 0;
                        text-align: left;
                    }
                    .info-box p {
                        margin: 10px 0;
                        line-height: 1.6;
                    }
                    .info-box strong { color: #333; }
                    .info-box code {
                        background: #e9ecef;
                        padding: 2px 8px;
                        border-radius: 4px;
                        font-family: monospace;
                        color: #495057;
                    }
                    .btn {
                        display: inline-block;
                        margin-top: 20px;
                        padding: 12px 30px;
                        background: #6ba6b6;
                        color: white;
                        text-decoration: none;
                        border-radius: 8px;
                        font-weight: bold;
                        transition: background 0.3s;
                    }
                    .btn:hover { background: #5a95a5; }
                </style>
            </head>
            <body>
                <div class="success-container">
                    <div class="icon">✅</div>
                    <h1>Mots de passe réinitialisés</h1>
                    <p>Les mots de passe des comptes de test ont été réinitialisés avec succès.</p>
                    
                    <div class="info-box">
                        <p><strong>Chargé de Mission (CM):</strong><br>
                        Email: <code>chargerdemission@yahoo.com</code><br>
                        Mot de passe: <code>password123</code></p>
                        
                        <p><strong>Technicien:</strong><br>
                        Email: <code>technicien.smartcampus@yahoo.com</code><br>
                        Mot de passe: <code>password123</code></p>
                    </div>
                    
                    <a href="/connexion" class="btn">Retour à la connexion</a>
                </div>
            </body>
            </html>
        ');
    }
}
