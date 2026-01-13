<?php

namespace App\Controller;

use App\Service\Security\SecurityService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Controller for security (login/logout).
 */
class SecurityController extends AbstractController
{
    /**
     * Handles the login page.
     *
     * @param SecurityService $securityService
     * @return Response
     */
    #[Route('/connexion', name: 'app_login')]
    public function login(SecurityService $securityService): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_accueil');
        }

        $loginData = $securityService->getLoginData();

        return $this->render('security/login.html.twig', [
            'last_username' => $loginData['lastUsername'],
            'error' => $loginData['error'],
        ]);
    }

    /**
     * Handles logout.
     *
     * @return void
     */
    #[Route('/deconnexion', name: 'app_logout')]
    public function logout(): void
    {
        throw new \Exception('Don\'t forget to activate logout in security.yaml');
    }
}
