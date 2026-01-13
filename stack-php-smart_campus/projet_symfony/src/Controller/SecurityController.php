<?php

namespace App\Controller;

use App\Service\Security\SecurityService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class SecurityController extends AbstractController
{
    #[Route('/connexion', name: 'app_login')]
    public function login(SecurityService $securityService): Response
    {
        // if user is already logged in, redirect to home
        if ($this->getUser()) {
            return $this->redirectToRoute('app_accueil');
        }

        $loginData = $securityService->getLoginData();

        return $this->render('security/login.html.twig', [
            'last_username' => $loginData['lastUsername'],
            'error' => $loginData['error'],
        ]);
    }

    #[Route('/deconnexion', name: 'app_logout')]
    public function logout(): void
    {
        // controller can be blank: it will never be called!
        throw new \Exception('Don\'t forget to activate logout in security.yaml');
    }
}
