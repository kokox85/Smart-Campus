<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class TestGestionController extends AbstractController
{
    #[Route('/test-gestion', name: 'app_test_gestion')]
    public function index(): Response
    {
        $user = $this->getUser();
        
        if (!$user) {
            return new Response('<h1>Non connecté</h1>');
        }
        
        $roles = $user->getRoles();
        $email = $user->getEmail();
        
        return new Response('
            <h1>Test Gestion - SUCCESS!</h1>
            <p>Email: ' . htmlspecialchars($email) . '</p>
            <p>Rôles: ' . implode(', ', $roles) . '</p>
            <p>Has ROLE_CM: ' . (in_array('ROLE_CM', $roles) ? 'OUI ✅' : 'NON ❌') . '</p>
            <hr>
            <a href="/gestion-salle">Essayer /gestion-salle</a>
        ');
    }
}
