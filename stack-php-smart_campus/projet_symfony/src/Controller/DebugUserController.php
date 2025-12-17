<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class DebugUserController extends AbstractController
{
    #[Route('/debug-user', name: 'app_debug_user')]
    public function index(): Response
    {
        $user = $this->getUser();
        
        if (!$user) {
            return new Response('<h1>Non connecté</h1><a href="/connexion">Se connecter</a>');
        }

        $roles = $user->getRoles();
        $email = $user->getEmail();
        
        $html = '
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <title>Debug User</title>
                <style>
                    body { font-family: Arial; padding: 40px; background: #f5f5f5; }
                    .info { background: white; padding: 20px; border-radius: 8px; max-width: 600px; margin: 0 auto; }
                    h1 { color: #2c3e50; }
                    .role { background: #27ae60; color: white; padding: 5px 10px; border-radius: 4px; display: inline-block; margin: 5px; }
                    .test { margin-top: 20px; padding: 15px; background: #ecf0f1; border-radius: 6px; }
                    a { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #3498db; color: white; text-decoration: none; border-radius: 6px; }
                    .success { color: #27ae60; font-weight: bold; }
                    .error { color: #e74c3c; font-weight: bold; }
                </style>
            </head>
            <body>
                <div class="info">
                    <h1>🔍 Informations Utilisateur</h1>
                    <p><strong>Email:</strong> ' . htmlspecialchars($email) . '</p>
                    <p><strong>Rôles:</strong></p>
                    <div>';
        
        foreach ($roles as $role) {
            $html .= '<span class="role">' . htmlspecialchars($role) . '</span>';
        }
        
        $html .= '</div>
                    
                    <div class="test">
                        <h3>Tests d\'accès</h3>
                        <p>ROLE_CM présent : ' . (in_array('ROLE_CM', $roles) ? '<span class="success">✅ OUI</span>' : '<span class="error">❌ NON</span>') . '</p>
                        <p>ROLE_TECHNICIEN présent : ' . (in_array('ROLE_TECHNICIEN', $roles) ? '<span class="success">✅ OUI</span>' : '<span class="error">❌ NON</span>') . '</p>
                        <p>ROLE_USER présent : ' . (in_array('ROLE_USER', $roles) ? '<span class="success">✅ OUI</span>' : '<span class="error">❌ NON</span>') . '</p>
                    </div>
                    
                    <a href="/gestion-salle">Tester accès Gestion Salle</a>
                    <a href="/accueil" style="background: #95a5a6;">Retour Accueil</a>
                </div>
            </body>
            </html>
        ';
        
        return new Response($html);
    }
}
