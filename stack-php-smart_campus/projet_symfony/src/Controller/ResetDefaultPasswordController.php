<?php

namespace App\Controller;

use App\Service\ResetDefaultPassword\ResetDefaultPasswordService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Controller for admin utility to reset default passwords.
 */
class ResetDefaultPasswordController extends AbstractController
{
    /**
     * Resets default passwords for test accounts and displays them.
     *
     * @param ResetDefaultPasswordService $resetDefaultPasswordService
     * @return Response
     */
    #[Route('/admin/reset-default-passwords', name: 'app_reset_default_passwords')]
    public function resetDefaultPasswords(
        ResetDefaultPasswordService $resetDefaultPasswordService
    ): Response {
        $result = $resetDefaultPasswordService->resetDefaultPasswords();
        $resetAccounts = $result['resetAccounts'];

        $accountsHtml = '';
        foreach ($resetAccounts as $account) {
            $role = htmlspecialchars($account['role']);
            $email = htmlspecialchars($account['email']);
            $password = htmlspecialchars($account['password']);
            $accountsHtml .= "<p><strong>{$role}:</strong><br>Email: <code>{$email}</code><br>Mot de passe: <code>{$password}</code></p>";
        }

        return new Response("
            <!DOCTYPE html>
            <html lang=\"fr\">
            <head>
                <meta charset=\"UTF-8\">
                <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">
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
                <div class=\"success-container\">
                    <div class=\"icon\">✅</div>
                    <h1>Mots de passe réinitialisés</h1>
                    <p>Les mots de passe des comptes de test ont été réinitialisés avec succès.</p>
                    
                    <div class=\"info-box\">
                        {$accountsHtml}
                    </div>
                    
                    <a href=\"/connexion\" class=\"btn\">Retour à la connexion</a>
                </div>
            </body>
            </html>
        ");
    }
}
